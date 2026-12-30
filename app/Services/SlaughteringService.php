<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Slaughtering;
use Illuminate\Support\Facades\DB;

class SlaughteringService
{
    public function assignVolunteers(Slaughtering $slaughtering, array $volunteerIds): Slaughtering
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $volunteerIds)));
        $animal = $slaughtering->animal;
        if ($animal && $animal->type === 'sapi' && count($uniqueIds) !== 7) {
            abort(422, 'Cow slaughtering requires exactly 7 administrative volunteers.');
        }

        $attach = collect($uniqueIds)
            ->mapWithKeys(fn (int $id): array => [$id => ['team_role' => 'administrasi']])
            ->all();

        $slaughtering->volunteers()->sync($attach);

        return $slaughtering->refresh();
    }

    public function markCut(Slaughtering $slaughtering, ?string $cutTime, ?float $meatTotalKg): Slaughtering
    {
        return DB::transaction(function () use ($slaughtering, $cutTime, $meatTotalKg): Slaughtering {
            $slaughtering->update([
                'cut_time' => $cutTime ?? $slaughtering->cut_time ?? now(),
                'meat_total_kg' => $meatTotalKg,
            ]);

            Animal::query()
                ->whereKey($slaughtering->animal_id)
                ->where('status', '!=', 'distributed')
                ->update(['status' => 'slaughtered']);

            return $slaughtering->refresh();
        });
    }
}
