<?php

namespace App\Http\Controllers;

use App\Http\Requests\DistributionStoreRequest;
use App\Http\Resources\DistributionResource;
use App\Models\Distribution;
use App\Models\Slaughtering;
use App\Services\AuditLogService;
use App\Services\DistributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class DistributionController extends Controller
{
    public function __construct(
        private readonly DistributionService $distributionService,
        private readonly AuditLogService $auditLogService,
    ) {}

    private function guardTenant(Request $request, Distribution $distribution): void
    {
        $mosqueId = $request->user()?->mosque_id;
        abort_if($mosqueId && $distribution->mosque_id && $distribution->mosque_id !== $mosqueId, 404);
    }

    public function show(Request $request, Distribution $distribution): InertiaResponse
    {
        $this->guardTenant($request, $distribution);
        $mosqueId = $request->user()?->mosque_id;
        $distribution->load(['animal', 'slaughtering.animal']);

        return Inertia::render('Distributions/Show', [
            'distribution' => (new DistributionResource($distribution))->resolve(),
            'slaughterings' => Slaughtering::query()
                ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
                ->with('animal:id,animal_number,type,weight,supplier')
                ->select('id', 'animal_id', 'date', 'location', 'distribution_status')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function index(Request $request): InertiaResponse
    {
        $mosqueId = $request->user()?->mosque_id;

        $distributions = Distribution::query()
            ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
            ->with(['animal', 'slaughtering.animal'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Distributions/Index', [
            'distributions' => DistributionResource::collection($distributions),
            'slaughterings' => Slaughtering::query()
                ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
                ->with('animal:id,animal_number,type,weight,supplier')
                ->select('id', 'animal_id', 'date', 'location', 'distribution_status')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(DistributionStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->user()?->mosque_id) {
            $data['mosque_id'] = $request->user()->mosque_id;
        }
        $distribution = Distribution::query()->create($data);
        $this->distributionService->syncSlaughteringStatus($distribution);
        $this->auditLogService->log('distribution.created', $distribution, null, $distribution->toArray());

        return back()->with('success', 'Distribusi dibuat.');
    }

    public function update(DistributionStoreRequest $request, Distribution $distribution): RedirectResponse
    {
        $this->guardTenant($request, $distribution);
        $before = $distribution->toArray();
        $oldSlaughteringId = $distribution->slaughtering_id;
        $distribution->update($request->validated());
        $this->distributionService->syncSlaughteringStatus($distribution);
        if ($oldSlaughteringId && $oldSlaughteringId !== $distribution->slaughtering_id) {
            $dummy = new Distribution(['slaughtering_id' => $oldSlaughteringId]);
            $this->distributionService->syncSlaughteringStatus($dummy);
        }
        $this->auditLogService->log('distribution.updated', $distribution, $before, $distribution->fresh()?->toArray());

        return back()->with('success', 'Distribusi diperbarui.');
    }

    public function destroy(Request $request, Distribution $distribution): RedirectResponse
    {
        $this->guardTenant($request, $distribution);
        $before = $distribution->toArray();
        $slaughteringId = $distribution->slaughtering_id;
        $distribution->delete();
        if ($slaughteringId) {
            $dummy = new Distribution(['slaughtering_id' => $slaughteringId]);
            $this->distributionService->syncSlaughteringStatus($dummy);
        }
        $this->auditLogService->log('distribution.deleted', $distribution, $before, null);

        return back()->with('success', 'Distribusi dihapus.');
    }

    public function markDelivered(Request $request, Distribution $distribution): RedirectResponse
    {
        $this->guardTenant($request, $distribution);
        $this->distributionService->markDelivered($distribution);

        return back()->with('success', 'Distribusi ditandai sebagai terkirim.');
    }
}
