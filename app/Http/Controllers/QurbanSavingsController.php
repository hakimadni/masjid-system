<?php

namespace App\Http\Controllers;

use App\Http\Requests\QurbanSavingsStoreRequest;
use App\Http\Resources\QurbanSavingResource;
use App\Models\Mosque;
use App\Models\QurbanSaving;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\QurbanSavingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class QurbanSavingsController extends Controller
{
    public function __construct(
        private readonly QurbanSavingsService $savingsService,
        private readonly AuditLogService $auditLogService,
    ) {}

    private function resolveMosqueId(Request $request): int
    {
        return (int) ($request->user()?->mosque_id ?: Mosque::query()->where('is_active', true)->value('id'));
    }

    private function guardTenant(Request $request, QurbanSaving $saving): void
    {
        $mosqueId = $request->user()?->mosque_id;
        abort_if($mosqueId && $saving->mosque_id && $saving->mosque_id !== $mosqueId, 404);
    }

    public function show(Request $request, QurbanSaving $saving): InertiaResponse
    {
        $this->guardTenant($request, $saving);
        $saving->load(['user', 'participants.animal']);

        return Inertia::render('QurbanSavings/Show', [
            'saving' => (new QurbanSavingResource($saving))->resolve(),
        ]);
    }

    public function index(Request $request): InertiaResponse
    {
        $mosqueId = $this->resolveMosqueId($request);

        $savings = QurbanSaving::query()
            ->where('mosque_id', $mosqueId)
            ->with(['user', 'participants.animal'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summaryBase = QurbanSaving::query()->where('mosque_id', $mosqueId);

        return Inertia::render('Admin/Qurban/Index', [
            'savings' => QurbanSavingResource::collection($savings),
            'users' => User::query()
                ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
                ->select('id', 'name')
                ->orderBy('name')
                ->get(),
            'summary' => [
                'total_accounts' => (clone $summaryBase)->count(),
                'total_balance' => (float) (clone $summaryBase)->sum('current_balance'),
                'completed_accounts' => (clone $summaryBase)->where('status', 'completed')->count(),
                'active_accounts' => (clone $summaryBase)->where('status', 'active')->count(),
                'avg_progress' => (float) DB::table('qurban_savings')
                    ->where('mosque_id', $mosqueId)
                    ->selectRaw('AVG(CASE WHEN target_amount > 0 THEN CASE WHEN (current_balance * 100.0 / target_amount) > 100 THEN 100 ELSE (current_balance * 100.0 / target_amount) END ELSE 0 END) as progress')
                    ->value('progress'),
            ],
        ]);
    }

    public function store(QurbanSavingsStoreRequest $request): RedirectResponse
    {
        $mosqueId = $this->resolveMosqueId($request);

        $data = $request->validated();
        $data['mosque_id'] = $mosqueId;

        $saving = QurbanSaving::query()->create($data);
        $this->savingsService->refreshEligibility($saving);
        $this->auditLogService->log('qurban_saving.created', $saving, null, $saving->toArray());

        return back()->with('success', 'Tabungan qurban berhasil dibuat.');
    }

    public function update(Request $request, QurbanSaving $saving): RedirectResponse
    {
        $this->guardTenant($request, $saving);

        $validated = $request->validate([
            'target_amount' => ['required', 'numeric', 'min:100000'],
            'status' => ['nullable', 'in:active,completed,cancelled'],
        ]);

        $before = $saving->toArray();
        $saving->update($validated);
        $this->savingsService->refreshEligibility($saving);

        $this->auditLogService->log('qurban_saving.updated', $saving, $before, $saving->fresh()?->toArray());

        return back()->with('success', 'Tabungan qurban berhasil diperbarui.');
    }

    public function destroy(Request $request, QurbanSaving $saving): RedirectResponse
    {
        $this->guardTenant($request, $saving);

        $before = $saving->toArray();
        $saving->delete();

        $this->auditLogService->log('qurban_saving.deleted', $saving, $before, null);

        return back()->with('success', 'Tabungan qurban dihapus.');
    }

    public function topup(Request $request, QurbanSaving $saving): RedirectResponse
    {
        $this->guardTenant($request, $saving);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->savingsService->topup($saving, (float) $validated['amount'], $validated['notes'] ?? null);

        return back()->with('success', 'Top up berhasil.');
    }

    public function withdraw(Request $request, QurbanSaving $saving): RedirectResponse
    {
        $this->guardTenant($request, $saving);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->savingsService->withdraw($saving, (float) $validated['amount'], $validated['notes'] ?? null);

        return back()->with('success', 'Penarikan berhasil.');
    }
}
