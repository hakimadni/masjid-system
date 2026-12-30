<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParticipantStoreRequest;
use App\Http\Resources\ParticipantResource;
use App\Models\Animal;
use App\Models\Participant;
use App\Models\QurbanSaving;
use App\Services\AuditLogService;
use App\Services\ParticipantGroupingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ParticipantController extends Controller
{
    public function __construct(
        private readonly ParticipantGroupingService $groupingService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function show(Request $request, Participant $participant): InertiaResponse
    {
        abort_unless($participant->mosque_id === $request->user()->mosque_id, 404);
        $participant->load(['animal', 'qurbanSaving.user:id,name']);

        return Inertia::render('Participants/Show', [
            'participant' => (new ParticipantResource($participant))->resolve(),
            'animals' => $this->availableAnimals($request),
            'savings' => $this->savingsOptions($request),
        ]);
    }

    public function index(Request $request): InertiaResponse
    {
        $participants = Participant::query()
            ->where('mosque_id', $request->user()->mosque_id)
            ->with(['animal', 'qurbanSaving.user:id,name'])
            ->latest()
            ->paginate(15);

        return Inertia::render('Participants/Index', [
            'participants' => ParticipantResource::collection($participants),
            'animals' => $this->availableAnimals($request),
            'savings' => $this->savingsOptions($request),
        ]);
    }

    public function store(ParticipantStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['mosque_id'] = $request->user()->mosque_id;
        $participant = $this->groupingService->addParticipant($data);
        $this->auditLogService->log('participant.created', $participant, null, $participant->toArray());

        return back()->with('success', 'Peserta berhasil dibuat.');
    }

    public function update(ParticipantStoreRequest $request, Participant $participant): RedirectResponse
    {
        abort_unless($participant->mosque_id === $request->user()->mosque_id, 404);

        $before = $participant->toArray();
        $participant = $this->groupingService->updateParticipant($participant, $request->validated());
        $this->auditLogService->log('participant.updated', $participant, $before, $participant->fresh()?->toArray());

        return back()->with('success', 'Peserta berhasil diperbarui.');
    }

    public function destroy(Request $request, Participant $participant): RedirectResponse
    {
        abort_unless($participant->mosque_id === $request->user()->mosque_id, 404);

        $before = $participant->toArray();
        $animal = $participant->animal;
        $participant->delete();
        if ($animal) {
            $this->groupingService->refreshAnimalStatus($animal);
        }
        $this->auditLogService->log('participant.deleted', $participant, $before, null);

        return back()->with('success', 'Peserta dihapus.');
    }

    public function autoGroup(Request $request): RedirectResponse
    {
        $count = $this->groupingService->autoGroupUnassignedCowParticipants($request->user()->mosque_id);

        return back()->with('success', "Auto grouping selesai: {$count} sapi diperbarui.");
    }

    /**
     * Animals of the active mosque that can still accept a participant, plus the
     * animal currently attached to the record being edited.
     */
    private function availableAnimals(Request $request)
    {
        return Animal::query()
            ->where('mosque_id', $request->user()->mosque_id)
            ->withCount('participants')
            ->orderBy('animal_year')
            ->orderBy('animal_sequence')
            ->get()
            ->map(fn (Animal $animal) => [
                'id' => $animal->id,
                'animal_number' => $animal->animal_number,
                'display_number' => $animal->display_number,
                'type' => $animal->type,
                'weight' => $animal->weight,
                'supplier' => $animal->supplier,
                'capacity' => $animal->capacity(),
                'participants_count' => $animal->participants_count,
            ])
            ->values();
    }

    private function savingsOptions(Request $request)
    {
        return QurbanSaving::query()
            ->where('mosque_id', $request->user()->mosque_id)
            ->select('id', 'user_id', 'current_balance', 'status')
            ->with('user:id,name')
            ->orderBy('id')
            ->get();
    }
}
