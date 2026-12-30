<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Mosque;
use App\Models\WakafRecord;
use App\Models\WakafUsage;
use App\Models\WakafWakif;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WakafController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    private function resolveMosque(Request $request): Mosque
    {
        $mosqueId = $request->user()?->mosque_id;

        if ($mosqueId) {
            return Mosque::query()->findOrFail($mosqueId);
        }

        return Mosque::query()->where('is_active', true)->firstOrFail();
    }

    public function index(Request $request): Response
    {
        $mosque = $this->resolveMosque($request);

        $wakif = WakafWakif::query()->where('mosque_id', $mosque->id)->orderBy('name')->get();

        $records = WakafRecord::query()
            ->where('mosque_id', $mosque->id)
            ->with('wakif:id,name,phone')
            ->latest()
            ->limit(50)
            ->get();

        $usages = WakafUsage::query()
            ->where('mosque_id', $mosque->id)
            ->with('record:id,purpose,wakaf_type,amount')
            ->latest()
            ->limit(50)
            ->get();

        $summary = [
            'total_pledged' => (float) WakafRecord::query()
                ->where('mosque_id', $mosque->id)
                ->where('status', 'pledged')
                ->sum('amount'),
            'total_received' => (float) WakafRecord::query()
                ->where('mosque_id', $mosque->id)
                ->where('status', 'received')
                ->sum('amount'),
            'total_allocated' => (float) WakafRecord::query()
                ->where('mosque_id', $mosque->id)
                ->where('status', 'allocated')
                ->sum('amount'),
            'total_completed' => (float) WakafRecord::query()
                ->where('mosque_id', $mosque->id)
                ->where('status', 'completed')
                ->sum('amount'),
            'total_usage' => (float) WakafUsage::query()
                ->where('mosque_id', $mosque->id)
                ->sum('amount'),
        ];

        return Inertia::render('Admin/Wakaf/Index', [
            'wakif' => $wakif,
            'records' => $records,
            'usages' => $usages,
            'summary' => $summary,
        ]);
    }

    public function storeWakif(Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'display_publicly' => ['boolean'],
        ]);

        WakafWakif::query()->create([
            'mosque_id' => $mosque->id,
            ...$validated,
        ]);

        return back()->with('success', 'Wakif berhasil ditambahkan.');
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);

        $validated = $request->validate([
            'wakaf_wakif_id' => [
                'nullable',
                Rule::exists('wakaf_wakif', 'id')->where(fn ($query) => $query->where('mosque_id', $mosque->id)),
            ],
            'wakaf_type' => ['required', 'in:uang,aset,fidiyah'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'asset_description' => ['nullable', 'string', 'max:500'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'pledged_date' => ['nullable', 'date'],
            'received_date' => ['nullable', 'date'],
            'status' => ['required', 'in:pledged,received,allocated,completed,cancelled'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        if ($request->hasFile('proof')) {
            $validated['proof_path'] = $request->file('proof')->store('wakaf_proofs', 'public');
        }
        unset($validated['proof']);

        $validated['amount'] = (float) ($validated['amount'] ?? 0);
        if ($validated['status'] === 'received' && empty($validated['received_date'])) {
            $validated['received_date'] = now()->toDateString();
        }

        $userId = $request->user()->id;

        DB::transaction(function () use ($mosque, $validated, $userId): void {
            $record = WakafRecord::query()->create([
                'mosque_id' => $mosque->id,
                ...$validated,
            ]);

            if ($record->status === 'received' && $record->wakaf_type === 'uang' && (float) $record->amount > 0) {
                $this->ensureIncomeFinanceTransaction($record, $userId);
            }

            $this->auditLogService->log('wakaf.record.created', $record, null, $record->toArray());
        });

        return back()->with('success', 'Data wakaf berhasil ditambahkan.');
    }

    public function updateRecord(Request $request, WakafRecord $record): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);
        abort_unless($record->mosque_id === $mosque->id, 404);

        $validated = $request->validate([
            'wakaf_wakif_id' => [
                'nullable',
                Rule::exists('wakaf_wakif', 'id')->where(fn ($query) => $query->where('mosque_id', $mosque->id)),
            ],
            'wakaf_type' => ['required', 'in:uang,aset,fidiyah'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'asset_description' => ['nullable', 'string', 'max:500'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'pledged_date' => ['nullable', 'date'],
            'proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        if ($request->hasFile('proof')) {
            if ($record->proof_path) {
                Storage::disk('public')->delete($record->proof_path);
            }
            $validated['proof_path'] = $request->file('proof')->store('wakaf_proofs', 'public');
        }
        unset($validated['proof']);

        $before = $record->toArray();
        $validated['amount'] = (float) ($validated['amount'] ?? $record->amount);
        $record->update($validated);

        $this->auditLogService->log('wakaf.record.updated', $record, $before, $record->fresh()?->toArray());

        return back()->with('success', 'Data wakaf berhasil diperbarui.');
    }

    public function destroyRecord(Request $request, WakafRecord $record): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);
        abort_unless($record->mosque_id === $mosque->id, 404);

        if (in_array($record->status, ['received', 'allocated', 'completed'], true)) {
            return back()->with('error', 'Data wakaf yang sudah diterima tidak dapat dihapus.');
        }

        $before = $record->toArray();
        if ($record->proof_path) {
            Storage::disk('public')->delete($record->proof_path);
        }
        $record->delete();

        $this->auditLogService->log('wakaf.record.deleted', $record, $before, null);

        return back()->with('success', 'Data wakaf berhasil dihapus.');
    }

    public function updateRecordStatus(WakafRecord $record, Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);
        abort_unless($record->mosque_id === $mosque->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:pledged,received,allocated,completed,cancelled'],
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($record, $validated, $userId): void {
            $before = $record->toArray();
            $updateData = ['status' => $validated['status']];

            if ($validated['status'] === 'received' && ! $record->received_date) {
                $updateData['received_date'] = now()->toDateString();
            } elseif ($validated['status'] === 'allocated' && ! $record->allocated_date) {
                $updateData['allocated_date'] = now()->toDateString();
            } elseif ($validated['status'] === 'completed' && ! $record->completed_date) {
                $updateData['completed_date'] = now()->toDateString();
            }

            $record->update($updateData);
            $record->refresh();

            if ($record->status === 'received' && $record->wakaf_type === 'uang' && (float) $record->amount > 0) {
                $this->ensureIncomeFinanceTransaction($record, $userId);
            }

            $this->auditLogService->log('wakaf.record.status-updated', $record, $before, $record->toArray());
        });

        return back()->with('success', 'Status wakaf diperbarui.');
    }

    public function storeUsage(Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);

        $validated = $request->validate([
            'wakaf_record_id' => [
                'required',
                Rule::exists('wakaf_records', 'id')->where(fn ($query) => $query->where('mosque_id', $mosque->id)),
            ],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:500'],
            'usage_date' => ['required', 'date'],
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($mosque, $validated, $userId): void {
            $usage = WakafUsage::query()->create([
                'mosque_id' => $mosque->id,
                ...$validated,
            ]);

            $account = FinanceAccount::query()
                ->where('mosque_id', $mosque->id)
                ->where('is_active', true)
                ->first();

            $categoryId = FinanceCategory::query()
                ->where('mosque_id', $mosque->id)
                ->where('entry_type', 'expense')
                ->value('id');

            if ($account && (float) $validated['amount'] > 0) {
                FinanceTransaction::query()->create([
                    'mosque_id' => $mosque->id,
                    'finance_account_id' => $account->id,
                    'finance_category_id' => $categoryId,
                    'title' => 'Penggunaan Wakaf - '.($validated['description'] ?: 'Realisasi Wakaf'),
                    'entry_type' => 'expense',
                    'amount' => $validated['amount'],
                    'payment_method' => 'transfer',
                    'transaction_date' => $validated['usage_date'],
                    'status' => 'approved',
                    'reference_no' => 'WKF-OUT-'.$usage->id,
                    'notes' => $validated['description'] ?? null,
                    'created_by' => $userId,
                    'approved_by' => $userId,
                    'approved_at' => now(),
                ]);
            }

            $this->auditLogService->log('wakaf.usage.created', $usage, null, $usage->toArray());
        });

        return back()->with('success', 'Penggunaan wakaf berhasil dicatat.');
    }

    private function ensureIncomeFinanceTransaction(WakafRecord $record, int $userId): void
    {
        $reference = 'WKF-IN-'.$record->id;
        $alreadyExists = FinanceTransaction::query()
            ->where('mosque_id', $record->mosque_id)
            ->where('reference_no', $reference)
            ->exists();

        if ($alreadyExists) {
            return;
        }

        $account = FinanceAccount::query()
            ->where('mosque_id', $record->mosque_id)
            ->where('is_active', true)
            ->first();

        if (! $account) {
            return;
        }

        $categoryId = FinanceCategory::query()
            ->where('mosque_id', $record->mosque_id)
            ->where('entry_type', 'income')
            ->value('id');

        FinanceTransaction::query()->create([
            'mosque_id' => $record->mosque_id,
            'finance_account_id' => $account->id,
            'finance_category_id' => $categoryId,
            'title' => 'Wakaf - '.($record->wakif?->name ?? 'Umum'),
            'entry_type' => 'income',
            'amount' => $record->amount,
            'payment_method' => 'transfer',
            'transaction_date' => $record->received_date ?? now()->toDateString(),
            'status' => 'approved',
            'reference_no' => $reference,
            'notes' => $record->purpose ?? 'Wakaf dana',
            'created_by' => $userId,
            'approved_by' => $userId,
            'approved_at' => now(),
        ]);
    }
}