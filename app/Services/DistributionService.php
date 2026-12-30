<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Distribution;
use App\Models\Slaughtering;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DistributionService
{
    public function markDelivered(Distribution $distribution): Distribution
    {
        return DB::transaction(function () use ($distribution): Distribution {
            $distribution->update([
                'status' => 'delivered',
                'delivered_at' => now(),
                'handled_by' => Auth::id(),
            ]);

            $this->syncSlaughteringStatus($distribution);

            if ($distribution->animal_id !== null) {
                $hasUndelivered = Distribution::query()
                    ->where('animal_id', $distribution->animal_id)
                    ->where('status', '!=', 'delivered')
                    ->exists();

                if (! $hasUndelivered) {
                    Animal::query()->whereKey($distribution->animal_id)->update(['status' => 'distributed']);
                }
            }

            return $distribution->refresh();
        });
    }

    public function syncSlaughteringStatus(Distribution $distribution): void
    {
        $slaughteringId = $distribution->slaughtering_id;

        if ($slaughteringId === null) {
            return;
        }

        $slaughtering = Slaughtering::query()->find($slaughteringId);
        if ($slaughtering === null) {
            return;
        }

        $totalDistributions = $slaughtering->distributions()->count();
        $deliveredDistributions = $slaughtering->distributions()->where('status', 'delivered')->count();

        if ($totalDistributions === 0) {
            return;
        }

        $newStatus = match (true) {
            $deliveredDistributions === 0 => 'pending',
            $deliveredDistributions < $totalDistributions => 'in_progress',
            $deliveredDistributions >= $totalDistributions => 'completed',
        };

        if ($slaughtering->distribution_status !== $newStatus) {
            $slaughtering->update(['distribution_status' => $newStatus]);
        }
    }
}
