<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Volunteer;
use Illuminate\Http\JsonResponse;

class QrController extends Controller
{
    public function showAnimalByQr(string $token): JsonResponse
    {
        $animal = Animal::query()
            ->where('qr_token', $token)
            ->withCount('participants')
            ->firstOrFail();

        return response()->json([
            'id' => $animal->id,
            'animal_number' => $animal->animal_number,
            'type' => $animal->type,
            'weight' => $animal->weight,
            'status' => $animal->status,
            'participants_count' => $animal->participants_count,
        ]);
    }

    public function showVolunteerByQr(string $token): JsonResponse
    {
        $volunteer = Volunteer::query()
            ->where('qr_token', $token)
            ->firstOrFail();

        return response()->json([
            'id' => $volunteer->id,
            'name' => $volunteer->name,
            'role_type' => $volunteer->role_type,
            'is_active' => $volunteer->is_active,
        ]);
    }
}
