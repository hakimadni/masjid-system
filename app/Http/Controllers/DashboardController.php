<?php

namespace App\Http\Controllers;

use App\Http\Resources\AnimalResource;
use App\Http\Resources\QurbanSavingResource;
use App\Http\Resources\SlaughteringResource;
use App\Models\Animal;
use App\Models\Distribution;
use App\Models\Participant;
use App\Models\QurbanSaving;
use App\Models\Slaughtering;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $mosqueId = $request->user()?->mosque_id;

        $animalQuery = Animal::query()->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId));
        $participantQuery = Participant::query()->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId));
        $savingQuery = QurbanSaving::query()->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId));
        $slaughteringQuery = Slaughtering::query()->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId));
        $distributionQuery = Distribution::query()->when($mosqueId, fn ($q) => $q->where('mosque_id', $mosqueId));

        $totalAnimals = (clone $animalQuery)->count();
        $totalParticipants = (clone $participantQuery)->count();
        $totalSavings = (clone $savingQuery)->count();
        $activeSavings = (clone $savingQuery)->where('status', 'active')->count();
        $completedSavings = (clone $savingQuery)->where('status', 'completed')->count();
        $slaughtered = (clone $animalQuery)->where('status', 'slaughtered')->count();
        $distributed = (clone $animalQuery)->where('status', 'distributed')->count();
        $totalMeatKg = (clone $slaughteringQuery)->sum('meat_total_kg');

        $totalCollection = (clone $savingQuery)->sum('current_balance');

        $recentSavings = QurbanSavingResource::collection(
            (clone $savingQuery)->with('user')->latest()->limit(5)->get()
        );

        $recentAnimals = AnimalResource::collection(
            (clone $animalQuery)->withCount('participants')->latest()->limit(5)->get()
        );

        $recentSlaughterings = SlaughteringResource::collection(
            (clone $slaughteringQuery)
                ->with('animal:id,animal_number,animal_year,animal_sequence,type,weight')
                ->withCount('volunteers')
                ->latest()
                ->limit(5)
                ->get()
        );

        return Inertia::render('Dashboard', [
            'analytics' => [
                'total_animals' => $totalAnimals,
                'total_participants' => $totalParticipants,
                'total_savings' => $totalSavings,
                'active_savings' => $activeSavings,
                'completed_savings' => $completedSavings,
                'total_collection' => $totalCollection,
                'slaughter_progress' => $totalAnimals > 0 ? round(($slaughtered / $totalAnimals) * 100, 2) : 0,
                'distribution_progress' => $totalAnimals > 0 ? round(($distributed / $totalAnimals) * 100, 2) : 0,
                'distribution_pending' => (clone $distributionQuery)->where('status', 'pending')->count(),
                'distribution_delivered' => (clone $distributionQuery)->where('status', 'delivered')->count(),
                'slaughtering_total' => (clone $slaughteringQuery)->count(),
                'total_meat_kg' => $totalMeatKg,
            ],
            'recent_savings' => $recentSavings,
            'recent_animals' => $recentAnimals,
            'recent_slaughterings' => $recentSlaughterings,
        ]);
    }
}
