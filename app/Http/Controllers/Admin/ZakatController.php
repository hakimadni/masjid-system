<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Mosque;
use App\Models\ZakatDistribution;
use App\Models\ZakatMustahik;
use App\Models\ZakatMuzakki;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ZakatController extends Controller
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
        $canSeeSensitive = $request->user()->hasPermissionTo('jamaah.sensitive.view');

        $muzakki = ZakatMuzakki::query()
            ->where('mosque_id', $mosque->id)
            ->latest()
            ->limit(50)
            ->get();

        $mustahik = ZakatMustahik::query()
            ->where('mosque_id', $mosque->id)
            ->where('is_active', true)
            ->get()
            ->map(function (ZakatMustahik $item) use ($canSeeSensitive): array {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'phone' => $canSeeSensitive ? $item->phone : ($item->phone ? substr($item->phone, 0, 4).'****'.substr($item->phone, -2) : null),
                    'address' => $canSeeSensitive ? $item->address : ($item->address ? 'Alamat Terlindungi' : null),
                    'category' => $item->category,
                    'notes' => $item->notes,
                    'is_masked' => ! $canSeeSensitive,
                ];
            })
            ->values();

        $distributions = ZakatDistribution::query()
            ->where('mosque_id', $mosque->id)
            ->with('mustahik:id,name,category')
            ->latest()
            ->limit(50)
            ->get();

        $summary = [
            'total_fitrah' => (float) ZakatMuzakki::query()
                ->where('mosque_id', $mosque->id)
                ->where('zakat_type', 'fitrah')
                ->where('status', 'confirmed')
                ->sum('money_amount'),
            'total_mal' => (float) ZakatMuzakki::query()
                ->where('mosque_id', $mosque->id)
                ->where('zakat_type', 'mal')
                ->where('status', 'confirmed')
                ->sum('money_amount'),
            'total_rice' => (float) ZakatMuzakki::query()
                ->where('mosque_id', $mosque->id)
                ->where('status', 'confirmed')
                ->sum('rice_amount'),
            'distributed_money' => (float) ZakatDistribution::query()
                ->where('mosque_id', $mosque->id)
                ->sum('money_amount'),
            'distributed_rice' => (float) ZakatDistribution::query()
                ->where('mosque_id', $mosque->id)
                ->sum('rice_amount'),
        ];

        return Inertia::render('Admin/Zakat/Index', [
            'muzakki' => $muzakki,
            'mustahik' => $mustahik,
            'distributions' => $distributions,
            'summary' => $summary,
            'mosque' => $mosque,
        ]);
    }

    public function storeMuzakki(Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'zakat_type' => ['required', 'in:fitrah,mal'],
            'payment_form' => ['required', 'in:uang,beras'],
            'money_amount' => ['nullable', 'numeric', 'min:0'],
            'rice_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        ZakatMuzakki::query()->create([
            'mosque_id' => $mosque->id,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'zakat_type' => $validated['zakat_type'],
            'payment_form' => $validated['payment_form'],
            'money_amount' => (float) ($validated['money_amount'] ?? 0),
            'rice_amount' => (float) ($validated['rice_amount'] ?? 0),
            'payment_date' => $validated['payment_date'],
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Data muzakki berhasil ditambahkan.');
    }

    public function updateMuzakkiStatus(ZakatMuzakki $muzakki, Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);
        abort_unless($muzakki->mosque_id === $mosque->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,rejected'],
        ]);

        if ($muzakki->status === $validated['status']) {
            return back()->with('success', 'Status muzakki sudah sesuai.');
        }

        $userId = $request->user()->id;

        DB::transaction(function () use ($muzakki, $validated, $userId): void {
            $before = $muzakki->toArray();
            $wasConfirmed = $muzakki->status === 'confirmed';

            $muzakki->update(['status' => $validated['status']]);

            if ($validated['status'] === 'confirmed' && ! $wasConfirmed && (float) $muzakki->money_amount > 0) {
                $account = FinanceAccount::query()
                    ->where('mosque_id', $muzakki->mosque_id)
                    ->where('is_active', true)
                    ->first();

                $categoryId = FinanceCategory::query()
                    ->where('mosque_id', $muzakki->mosque_id)
                    ->where('entry_type', 'income')
                    ->value('id');

                $reference = 'ZKT-IN-'.$muzakki->id;
                $alreadyExists = FinanceTransaction::query()
                    ->where('mosque_id', $muzakki->mosque_id)
                    ->where('reference_no', $reference)
                    ->exists();

                if ($account && ! $alreadyExists) {
                    FinanceTransaction::query()->create([
                        'mosque_id' => $muzakki->mosque_id,
                        'finance_account_id' => $account->id,
                        'finance_category_id' => $categoryId,
                        'title' => "Zakat {$muzakki->zakat_type} - {$muzakki->name}",
                        'entry_type' => 'income',
                        'amount' => $muzakki->money_amount,
                        'payment_method' => 'transfer',
                        'transaction_date' => $muzakki->payment_date,
                        'status' => 'approved',
                        'reference_no' => $reference,
                        'notes' => $muzakki->notes,
                        'created_by' => $userId,
                        'approved_by' => $userId,
                        'approved_at' => now(),
                    ]);
                }
            } elseif ($validated['status'] === 'rejected' && $wasConfirmed) {
                FinanceTransaction::query()
                    ->where('mosque_id', $muzakki->mosque_id)
                    ->where('reference_no', 'ZKT-IN-'.$muzakki->id)
                    ->delete();
            }

            $this->auditLogService->log('zakat.muzakki.status-updated', $muzakki, $before, $muzakki->fresh()?->toArray());
        });

        return back()->with('success', 'Status muzakki diperbarui.');
    }

    public function storeMustahik(Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'category' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        ZakatMustahik::query()->create([
            'mosque_id' => $mosque->id,
            ...$validated,
        ]);

        return back()->with('success', 'Data mustahik berhasil ditambahkan.');
    }

    public function storeDistribution(Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);

        $validated = $request->validate([
            'mustahik_id' => [
                'required',
                Rule::exists('zakat_mustahik', 'id')->where(fn ($query) => $query->where('mosque_id', $mosque->id)),
            ],
            'zakat_type' => ['required', 'in:fitrah,mal'],
            'money_amount' => ['nullable', 'numeric', 'min:0'],
            'rice_amount' => ['nullable', 'numeric', 'min:0'],
            'distribution_date' => ['required', 'date'],
            'received' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $moneyAmount = (float) ($validated['money_amount'] ?? 0);
        $riceAmount = (float) ($validated['rice_amount'] ?? 0);
        $userId = $request->user()->id;

        DB::transaction(function () use ($mosque, $validated, $moneyAmount, $riceAmount, $userId): void {
            $distribution = ZakatDistribution::query()->create([
                'mosque_id' => $mosque->id,
                'mustahik_id' => $validated['mustahik_id'],
                'zakat_type' => $validated['zakat_type'],
                'money_amount' => $moneyAmount,
                'rice_amount' => $riceAmount,
                'distribution_date' => $validated['distribution_date'],
                'received' => (bool) ($validated['received'] ?? true),
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($moneyAmount > 0) {
                $account = FinanceAccount::query()
                    ->where('mosque_id', $mosque->id)
                    ->where('is_active', true)
                    ->first();

                $categoryId = FinanceCategory::query()
                    ->where('mosque_id', $mosque->id)
                    ->where('entry_type', 'expense')
                    ->value('id');

                if ($account) {
                    FinanceTransaction::query()->create([
                        'mosque_id' => $mosque->id,
                        'finance_account_id' => $account->id,
                        'finance_category_id' => $categoryId,
                        'title' => "Distribusi Zakat {$validated['zakat_type']} - ".($distribution->mustahik?->name ?? 'Mustahik'),
                        'entry_type' => 'expense',
                        'amount' => $moneyAmount,
                        'payment_method' => 'cash',
                        'transaction_date' => $validated['distribution_date'],
                        'status' => 'approved',
                        'reference_no' => 'ZKT-OUT-'.$distribution->id,
                        'notes' => $validated['notes'] ?? null,
                        'created_by' => $userId,
                        'approved_by' => $userId,
                        'approved_at' => now(),
                    ]);
                }
            }

            $this->auditLogService->log('zakat.distribution.created', $distribution, null, $distribution->toArray());
        });

        return back()->with('success', 'Data distribusi zakat berhasil ditambahkan.');
    }
}