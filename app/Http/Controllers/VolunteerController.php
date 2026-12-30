<?php

namespace App\Http\Controllers;

use App\Http\Requests\VolunteerStoreRequest;
use App\Http\Resources\VolunteerResource;
use App\Models\Volunteer;
use App\Services\AuditLogService;
use App\Services\VolunteerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class VolunteerController extends Controller
{
    public function __construct(
        private readonly VolunteerService $volunteerService,
        private readonly AuditLogService $auditLogService,
    ) {}

    private function guardTenant(Request $request, Volunteer $volunteer): void
    {
        $mosqueId = $request->user()?->mosque_id;
        abort_if($mosqueId && $volunteer->mosque_id && $volunteer->mosque_id !== $mosqueId, 404);
    }

    public function show(Request $request, Volunteer $volunteer): InertiaResponse
    {
        $this->guardTenant($request, $volunteer);

        return Inertia::render('Volunteers/Show', [
            'volunteer' => (new VolunteerResource($volunteer))->resolve(),
        ]);
    }

    public function index(Request $request): InertiaResponse
    {
        $mosqueId = $request->user()?->mosque_id;

        $volunteers = Volunteer::query()
            ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Volunteers/Index', [
            'volunteers' => VolunteerResource::collection($volunteers),
        ]);
    }

    public function store(VolunteerStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->user()?->mosque_id) {
            $data['mosque_id'] = $request->user()->mosque_id;
        }
        $volunteer = $this->volunteerService->create($data);
        $this->auditLogService->log('volunteer.created', $volunteer, null, $volunteer->toArray());

        return back()->with('success', 'Relawan berhasil dibuat.');
    }

    public function update(VolunteerStoreRequest $request, Volunteer $volunteer): RedirectResponse
    {
        $this->guardTenant($request, $volunteer);
        $before = $volunteer->toArray();
        $volunteer = $this->volunteerService->update($volunteer, $request->validated());
        $this->auditLogService->log('volunteer.updated', $volunteer, $before, $volunteer->toArray());

        return back()->with('success', 'Relawan diperbarui.');
    }

    public function destroy(Request $request, Volunteer $volunteer): RedirectResponse
    {
        $this->guardTenant($request, $volunteer);
        $before = $volunteer->toArray();
        $volunteer->delete();
        $this->auditLogService->log('volunteer.deleted', $volunteer, $before, null);

        return back()->with('success', 'Relawan dihapus.');
    }

    public function idCardPdf(Request $request, Volunteer $volunteer): Response
    {
        $this->guardTenant($request, $volunteer);
        $pdf = Pdf::loadView('pdf.volunteer-id-card', ['volunteers' => [$volunteer]])
            ->setPaper([0, 0, 269.291, 382.677], 'portrait');

        return $pdf->download("id-card-relawan-{$volunteer->id}.pdf");
    }

    public function batchIdCardPdf(Request $request): Response
    {
        $mosqueId = $request->user()?->mosque_id;
        $volunteers = Volunteer::query()
            ->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId))
            ->with('mosque')
            ->where('is_active', true)
            ->get();
        $pdf = Pdf::loadView('pdf.volunteer-id-card', compact('volunteers'))
            ->setPaper([0, 0, 269.291, 382.677], 'portrait');

        return $pdf->download('id-card-relawan-batch.pdf');
    }
}
