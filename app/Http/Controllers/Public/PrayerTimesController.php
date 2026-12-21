<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Http\Controllers\Public\TvDisplayController;
use App\Models\FinanceTransaction;
use App\Models\Media;
use App\Models\Mosque;
use App\Services\PrayerTimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PrayerTimesController extends Controller
{
    /**
     * Get today's prayer times with night mode status for theme detection
     */
    public function today(Request $request, PrayerTimeService $prayerTimeService): JsonResponse
    {
        $cityId = (string) ($request->query('city_id', PrayerTimeService::DEFAULT_CITY_ID));
        $times = $prayerTimeService->getTodayPrayerTimes($cityId);
        $info = $prayerTimeService->getPrayerWindowInfo($times);

        return response()->json([
            'status' => 'success',
            'data' => $times,
            'info' => $info,
            'server_time' => now(PrayerTimeService::TIMEZONE)->format('Y-m-d H:i:s'),
            'timezone' => PrayerTimeService::TIMEZONE,
        ]);
    }

    /**
     * Render the canonical Metronic TV display at the legacy public URL.
     *
     * The mode query is kept compatible with existing links by translating it
     * to the TV controller's read-only preview query.
     */
    public function index(Request $request, TvDisplayController $tvDisplayController, PrayerTimeService $prayerTimeService)
    {
        $mode = (string) $request->query('mode', 'normal');
        $previewByMode = [
            'jumat' => 'jumat',
            'kajian' => 'kajian',
            'laporan' => 'laporan',
            'media' => 'media',
        ];

        if (! $request->query('preview') && isset($previewByMode[$mode])) {
            $request->query->set('preview', $previewByMode[$mode]);
        }

        return $tvDisplayController->index($request, $prayerTimeService);
    }


    /**
     * Fetch prayer times from MyQuran API
     */
    private function fetchPrayerTimes(string $cityId): array
    {
        $currentYear = now()->year;
        $currentMonth = now()->month;

        $response = Http::get(
            "https://api.myquran.com/v3/sholat/jadwal/{$cityId}/{$currentYear}/{$currentMonth}"
        );

        if ($response->successful() && $response->json('status') === true) {
            return $response->json('data');
        }

        // Fallback: try previous month if current month fails
        $prevMonth = now()->subMonth()->month;
        $prevYear = now()->subMonth()->year;

        $response = Http::get(
            "https://api.myquran.com/v3/sholat/jadwal/{$cityId}/{$prevYear}/{$prevMonth}"
        );

        if ($response->successful() && $response->json('status') === true) {
            return $response->json('data');
        }

        // Return empty data if both fail
        return [
            'id' => $cityId,
            'jadwal' => [],
        ];
    }
}
