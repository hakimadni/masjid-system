<?php

namespace App\Services;

use App\Models\Animal;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AnimalService
{
    public function __construct(
        private readonly AnimalNumberAllocator $numberAllocator,
    ) {}

    public function create(array $data): Animal
    {
        $data['qr_token'] = (string) Str::uuid();
        $data['animal_year'] = (int) ($data['animal_year'] ?? now()->year);
        unset($data['animal_sequence'], $data['animal_number']);

        if (($data['slaughter_type'] ?? 'onsite') === 'onsite') {
            $data['vendor'] = null;
            $data['vendor_cost'] = null;
            $data['pickup_schedule'] = null;
            $data['external_status'] = null;
        }

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                return DB::transaction(function () use ($data): Animal {
                    $sequence = $this->numberAllocator->nextSequence((int) $data['mosque_id'], (int) $data['animal_year']);

                    return Animal::query()->create($data + [
                        'animal_sequence' => $sequence,
                        'animal_number' => $this->numberAllocator->format((int) $data['animal_year'], $sequence),
                    ]);
                });
            } catch (QueryException $exception) {
                // A concurrent insert took the sequence first; retry with a fresh one.
                if ($attempt === 5 || ! $this->isDuplicateNumber($exception)) {
                    throw $exception;
                }
            }
        }

        throw new \RuntimeException('Unable to allocate an animal number.');
    }

    public function update(Animal $animal, array $data): Animal
    {
        if (($data['slaughter_type'] ?? $animal->slaughter_type) === 'onsite') {
            $data['vendor'] = null;
            $data['vendor_cost'] = null;
            $data['pickup_schedule'] = null;
            $data['external_status'] = null;
        }

        // The number is allocated once at creation and never reassigned by an edit.
        unset($data['animal_year'], $data['animal_sequence'], $data['animal_number']);

        $animal->update($data);

        return $animal->refresh();
    }

    private function isDuplicateNumber(QueryException $exception): bool
    {
        $sqlState = (string) $exception->getCode();
        $message = $exception->getMessage();

        return in_array($sqlState, ['23000', '23505'], true)
            && (str_contains($message, 'animal_sequence') || str_contains($message, 'animal_number') || str_contains($message, 'UNIQUE'));
    }
}
