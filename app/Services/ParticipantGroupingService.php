<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;

class ParticipantGroupingService
{
    public function addParticipant(array $data): Participant
    {
        return DB::transaction(function () use ($data): Participant {
            $animal = Animal::query()->lockForUpdate()->findOrFail($data['animal_id']);
            if (($data['mosque_id'] ?? $animal->mosque_id) !== $animal->mosque_id) {
                abort(422, 'Animal belongs to another mosque.');
            }
            $data['mosque_id'] = $animal->mosque_id;

            if ($animal->participants()->count() >= $animal->capacity()) {
                abort(422, $animal->isCow() ? 'Cow already has 7 participants.' : 'Animal already has a participant.');
            }

            $data['slot_number'] = $this->nextSlot($animal);

            $participant = Participant::query()->create($data);

            $this->refreshAnimalStatus($animal);

            return $participant;
        });
    }

    public function updateParticipant(Participant $participant, array $data): Participant
    {
        return DB::transaction(function () use ($participant, $data): Participant {
            $oldId = (int) $participant->animal_id;
            $newId = (int) $data['animal_id'];

            if ($oldId <= $newId) {
                $oldAnimal = Animal::query()->lockForUpdate()->findOrFail($oldId);
                $newAnimal = $newId === $oldId ? $oldAnimal : Animal::query()->lockForUpdate()->findOrFail($newId);
            } else {
                $newAnimal = Animal::query()->lockForUpdate()->findOrFail($newId);
                $oldAnimal = Animal::query()->lockForUpdate()->findOrFail($oldId);
            }

            if ($oldAnimal->mosque_id !== $newAnimal->mosque_id || $newAnimal->mosque_id !== $participant->mosque_id) {
                abort(422, 'Animal belongs to another mosque.');
            }

            $moved = $newAnimal->id !== $oldAnimal->id;

            if ($moved && $newAnimal->participants()->count() >= $newAnimal->capacity()) {
                abort(422, $newAnimal->isCow() ? 'Cow already has 7 participants.' : 'Animal already has a participant.');
            }

            // Same animal keeps its slot; a move takes the first free slot.
            $data['slot_number'] = $moved ? $this->nextSlot($newAnimal) : $participant->slot_number;

            $participant->update($data);

            if ($moved) {
                $this->refreshAnimalStatus($oldAnimal);
                $this->refreshAnimalStatus($newAnimal);
            }

            return $participant->refresh();
        });
    }

    /**
     * First unused slot (1..capacity). Counting rows is not enough: deleting a
     * middle participant leaves a gap that would otherwise collide with an
     * existing slot on the unique (animal_id, slot_number) index.
     */
    public function nextSlot(Animal $animal): ?int
    {
        if (! $animal->isCow()) {
            return null;
        }

        $taken = $animal->participants()
            ->whereNotNull('slot_number')
            ->pluck('slot_number')
            ->map(fn ($slot) => (int) $slot)
            ->all();

        for ($slot = 1; $slot <= $animal->capacity(); $slot++) {
            if (! in_array($slot, $taken, true)) {
                return $slot;
            }
        }

        return null;
    }

    public function autoGroupUnassignedCowParticipants(?int $mosqueId = null): int
    {
        $updated = 0;

        Animal::query()
            ->when($mosqueId, fn ($query) => $query->where('mosque_id', $mosqueId))
            ->where('type', 'sapi')
            ->whereIn('status', ['available', 'assigned'])
            ->get()
            ->each(function (Animal $animal) use (&$updated): void {
                if ($animal->participants()->count() >= $animal->capacity() && $animal->status !== 'assigned') {
                    $animal->update(['status' => 'assigned']);
                    $updated++;
                }
            });

        return $updated;
    }

    public function refreshAnimalStatus(Animal $animal): void
    {
        // Only the assignment stage of a cow is capacity-driven; once an animal
        // is slaughtered or distributed, participant edits must not rewind it.
        if (! $animal->isCow() || ! in_array($animal->status, ['available', 'assigned'], true)) {
            return;
        }

        $count = $animal->participants()->count();
        $animal->update(['status' => $count >= $animal->capacity() ? 'assigned' : 'available']);
    }
}
