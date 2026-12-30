<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnimalStoreRequest;
use App\Http\Resources\AnimalResource;
use App\Models\Animal;
use App\Services\AnimalService;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AnimalController extends Controller
{
    public function __construct(
        private readonly AnimalService $animalService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function show(Request $request, Animal $animal): Response
    {
        abort_unless($animal->mosque_id === $request->user()->mosque_id, 404);

        $animal->load(['participants', 'slaughtering']);

        return Inertia::render('Animals/Show', [
            'animal' => (new AnimalResource($animal))->resolve(),
        ]);
    }

    public function index(Request $request): Response
    {
        $animals = Animal::query()
            ->where('mosque_id', $request->user()->mosque_id)
            ->withCount('participants')
            ->with(['participants', 'slaughtering'])
            ->latest()
            ->paginate(15);

        return Inertia::render('Animals/Index', [
            'animals' => AnimalResource::collection($animals),
        ]);
    }

    public function store(AnimalStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        if ($request->user()?->mosque_id) {
            $validated['mosque_id'] = $request->user()->mosque_id;
        }
        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('animals', 'public');
        }
        unset($validated['photo']);

        $animal = $this->animalService->create($validated);
        $this->auditLogService->log('animal.created', $animal, null, $animal->toArray());

        return back()->with('success', 'Hewan berhasil dibuat.');
    }

    public function update(AnimalStoreRequest $request, Animal $animal): RedirectResponse
    {
        abort_unless($animal->mosque_id === $request->user()->mosque_id, 404);

        $before = $animal->toArray();
        $validated = $request->validated();
        if ($request->hasFile('photo')) {
            if ($animal->photo_path) {
                Storage::disk('public')->delete($animal->photo_path);
            }
            $validated['photo_path'] = $request->file('photo')->store('animals', 'public');
        }
        unset($validated['photo']);

        $animal = $this->animalService->update($animal, $validated);
        $this->auditLogService->log('animal.updated', $animal, $before, $animal->toArray());

        return back()->with('success', 'Hewan berhasil diperbarui.');
    }

    public function destroy(Request $request, Animal $animal): RedirectResponse
    {
        abort_unless($animal->mosque_id === $request->user()->mosque_id, 404);

        $before = $animal->toArray();
        if ($animal->photo_path) {
            Storage::disk('public')->delete($animal->photo_path);
        }
        $animal->delete();
        $this->auditLogService->log('animal.deleted', $animal, $before, null);

        return back()->with('success', 'Hewan dihapus.');
    }
}
