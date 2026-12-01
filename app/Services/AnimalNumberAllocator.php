<?php

namespace App\Services;

use App\Models\Animal;

/**
 * Allocates the per-mosque, per-year animal number (e.g. QB-2026-001).
 *
 * Callers that need race safety must run `nextSequence()` inside the same
 * transaction as the INSERT: the SELECT ... FOR UPDATE then serializes
 * concurrent allocations for the same mosque/year, and the unique index on
 * (mosque_id, animal_year, animal_sequence) rejects anything that slips
 * through so the caller can retry (see AnimalService::create).
 */
class AnimalNumberAllocator
{
    /**
     * Fill animal_year / animal_sequence / animal_number on an unsaved model.
     * Best-effort only; AnimalService::create() is the transactional path.
     */
    public function assign(Animal $animal): void
    {
        $year = (int) ($animal->animal_year ?: now()->year);
        $sequence = $this->nextSequence((int) $animal->mosque_id, $year);

        $animal->animal_year = $year;
        $animal->animal_sequence = $sequence;
        $animal->animal_number = $this->format($year, $sequence);
    }

    /**
     * Next free sequence for a mosque/year. Run inside the inserting
     * transaction so the row lock covers the INSERT as well.
     */
    public function nextSequence(int $mosqueId, int $year): int
    {
        $last = Animal::query()
            ->where('mosque_id', $mosqueId)
            ->where('animal_year', $year)
            ->lockForUpdate()
            ->max('animal_sequence');

        return ((int) $last) + 1;
    }

    public function format(int $year, int $sequence): string
    {
        return sprintf('QB-%d-%03d', $year, $sequence);
    }
}
