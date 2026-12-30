<?php

namespace App\Http\Controllers;

use App\Http\Requests\SlaughteringStoreRequest;
use App\Http\Resources\SlaughteringResource;
use App\Models\Animal;
use App\Models\Slaughtering;
use App\Services\AuditLogService;
use App\Services\SlaughteringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SlaughteringController extends Controller
{
    public function __construct(
        private readonly SlaughteringService $slaughteringService,
        private readonly AuditLogService $auditLogService,
    ) {}

    private function guardTenant(Request $request, Slaughtering $slaughtering): void
    {
        $mosqueId = $request->user()?->mosque_id;
        abort_if($mosqueId && $slaughtering->mosque_id && $slaughtering->mosque_id !== $mosqueId, 404);
    }

    public function show(Request $request, Slaughtering $slaughtering): InertiaResponse
    {
        $this->guardTenant($request, $slaughtering);
        $mosqueId = $request->user()?->mosque_id;
        $slaughtering->load(['animal.participants', 'volunteers']);

        return Inertia::render('Slaughterings/Show', [
            'slaughtering' => (new SlaughteringResource($slaughtering))->resolve(),
            'animals' => Animal::query()
                ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
                ->select('id', 'animal_number', 'animal_year', 'animal_sequence', 'type', 'weight', 'supplier', 'status', 'price')
                ->whereIn('status', ['available', 'assigned', 'slaughtered'])
                ->withCount('participants')
                ->orderBy('id')
                ->get(),
            'volunteers' => \App\Models\Volunteer::query()
                ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
                ->select('id', 'name', 'phone', 'role_type')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function index(Request $request): InertiaResponse
    {
        $mosqueId = $request->user()?->mosque_id;

        $slaughterings = Slaughtering::query()
            ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
            ->with(['animal.participants'])
            ->withCount('volunteers')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Slaughterings/Index', [
            'slaughterings' => SlaughteringResource::collection($slaughterings),
            'animals' => Animal::query()
                ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
                ->select('id', 'animal_number', 'animal_year', 'animal_sequence', 'type', 'weight', 'supplier', 'status', 'price')
                ->whereIn('status', ['available', 'assigned', 'slaughtered'])
                ->withCount('participants')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(SlaughteringStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->user()?->mosque_id) {
            $data['mosque_id'] = $request->user()->mosque_id;
        }
        $slaughtering = Slaughtering::query()->create($data);
        $this->auditLogService->log('slaughtering.created', $slaughtering, null, $slaughtering->toArray());

        return back()->with('success', 'Data penyembelihan dibuat.');
    }

    public function update(SlaughteringStoreRequest $request, Slaughtering $slaughtering): RedirectResponse
    {
        $this->guardTenant($request, $slaughtering);
        $before = $slaughtering->toArray();
        $slaughtering->update($request->validated());
        $this->auditLogService->log('slaughtering.updated', $slaughtering, $before, $slaughtering->fresh()?->toArray());

        return back()->with('success', 'Data penyembelihan diperbarui.');
    }

    public function destroy(Request $request, Slaughtering $slaughtering): RedirectResponse
    {
        $this->guardTenant($request, $slaughtering);
        $before = $slaughtering->toArray();
        $slaughtering->delete();
        $this->auditLogService->log('slaughtering.deleted', $slaughtering, $before, null);

        return back()->with('success', 'Data penyembelihan dihapus.');
    }

    public function assignVolunteers(Request $request, Slaughtering $slaughtering): RedirectResponse
    {
        $this->guardTenant($request, $slaughtering);
        $validated = $request->validate([
            'volunteer_ids' => ['required', 'array', 'min:1'],
            'volunteer_ids.*' => ['required', 'exists:volunteers,id'],
        ]);

        $this->slaughteringService->assignVolunteers($slaughtering, $validated['volunteer_ids']);

        return back()->with('success', 'Relawan berhasil ditugaskan.');
    }

    public function markCut(Request $request, Slaughtering $slaughtering): RedirectResponse
    {
        $this->guardTenant($request, $slaughtering);
        $validated = $request->validate([
            'cut_time' => ['nullable', 'date'],
            'meat_total_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->slaughteringService->markCut(
            $slaughtering,
            $validated['cut_time'] ?? null,
            isset($validated['meat_total_kg']) ? (float) $validated['meat_total_kg'] : null,
        );

        return back()->with('success', 'Penyembelihan berhasil diperbarui.');
    }
}
