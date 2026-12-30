<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PrayerTimeService
{
    /**
     * Default city ID for Jakarta in MyQuran API
     */
    public const DEFAULT_CITY_ID = '1301';

    /**
     * Default timezone
     */
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Get today's prayer times for Jakarta (or specified city ID)
     * Cached for up to 24 hours
     */
    public function getTodayPrayerTimes(string $cityId = self::DEFAULT_CITY_ID): array
    {
        $now = Carbon::now(self::TIMEZONE);
        $dateStr = $now->format('Y-m-d');
        $cacheKey = "prayer_times_today_{$cityId}_{$dateStr}";

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $live = $this->fetchFromMyQuran($cityId, $now) ?? $this->fetchFromAladhan($now);
        if ($live !== null) {
            Cache::put($cacheKey, $live, 86400);

            return $live;
        }

        $fallback = $this->getDefaultTimes($dateStr);
        Cache::put($cacheKey, $fallback, 900);

        return $fallback;
    }

    /**
     * Determine if current time (or given time) falls into night mode (Maghrib until Syuruq/Terbit)
     */
    public function isNightMode(?array $prayerTimes = null, ?string $currentTime = null): bool
    {
        $prayerTimes = $prayerTimes ?: $this->getTodayPrayerTimes();
        $currentTime = $currentTime ?: Carbon::now(self::TIMEZONE)->format('H:i');

        $maghrib = $prayerTimes['maghrib'] ?? '17:55';
        $syuruq = $prayerTimes['syuruq'] ?? ($prayerTimes['terbit'] ?? '05:40');

        return ($currentTime >= $maghrib || $currentTime < $syuruq);
    }

    /**
     * Get window details including status text and time range
     */
    public function getPrayerWindowInfo(?array $prayerTimes = null, ?string $currentTime = null): array
    {
        $prayerTimes = $prayerTimes ?: $this->getTodayPrayerTimes();
        $currentTime = $currentTime ?: Carbon::now(self::TIMEZONE)->format('H:i');

        $isNight = $this->isNightMode($prayerTimes, $currentTime);
        $maghrib = $prayerTimes['maghrib'] ?? '17:55';
        $syuruq = $prayerTimes['syuruq'] ?? ($prayerTimes['terbit'] ?? '05:40');

        return [
            'is_night' => $isNight,
            'current_time' => $currentTime,
            'maghrib' => $maghrib,
            'terbit' => $syuruq,
            'syuruq' => $syuruq,
            'status_text' => $isNight
                ? "Mode Malam Aktif: Waktu Maghrib ({$maghrib}) s/d Syuruq ({$syuruq}) WIB"
                : "Mode Siang Aktif: Waktu Syuruq ({$syuruq}) s/d Maghrib ({$maghrib}) WIB",
        ];
    }

    /**
     * Fetch from MyQuran API (v2)
     */
    private function fetchFromMyQuran(string $cityId, Carbon $now): ?array
    {
        try {
            $year = $now->year;
            $month = sprintf('%02d', $now->month);
            $day = sprintf('%02d', $now->day);

            $url = "https://api.myquran.com/v2/sholat/jadwal/{$cityId}/{$year}/{$month}/{$day}";
            $response = Http::timeout(4)->get($url);

            if ($response->successful() && $response->json('status') === true) {
                $jadwal = $response->json('data.jadwal');
                if (is_array($jadwal) && isset($jadwal['maghrib'])) {
                    $terbit = $jadwal['terbit'] ?? '05:30';
                    return [
                        'imsak' => $jadwal['imsak'] ?? '04:15',
                        'subuh' => $jadwal['subuh'] ?? '04:25',
                        'terbit' => $terbit,
                        'syuruq' => $terbit,
                        'dhuha' => $jadwal['dhuha'] ?? '05:50',
                        'dzuhur' => $jadwal['dzuhur'] ?? '11:45',
                        'ashar' => $jadwal['ashar'] ?? '14:50',
                        'maghrib' => $jadwal['maghrib'],
                        'isya' => $jadwal['isya'] ?? '18:55',
                        'date' => $jadwal['date'] ?? $now->format('Y-m-d'),
                        'source' => 'myquran',
                        'city' => $response->json('data.lokasi') ?? 'KOTA JAKARTA',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed fetching prayer times from MyQuran API: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Fallback: Fetch from Aladhan API
     */
    private function fetchFromAladhan(Carbon $now): ?array
    {
        try {
            $response = Http::timeout(4)->get('https://api.aladhan.com/v1/timingsByCity', [
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'method' => 11, // Majlis Ugama Islam Singapura or Kemenag compatible
            ]);

            if ($response->successful()) {
                $timings = $response->json('data.timings');
                if (is_array($timings) && isset($timings['Maghrib'])) {
                    $clean = fn($t) => substr(trim($t), 0, 5);
                    $terbit = $clean($timings['Sunrise'] ?? '05:30');
                    return [
                        'imsak' => $clean($timings['Imsak'] ?? '04:15'),
                        'subuh' => $clean($timings['Fajr'] ?? '04:25'),
                        'terbit' => $terbit,
                        'syuruq' => $terbit,
                        'dhuha' => $terbit,
                        'dzuhur' => $clean($timings['Dhuhr'] ?? '11:45'),
                        'ashar' => $clean($timings['Asr'] ?? '14:50'),
                        'maghrib' => $clean($timings['Maghrib'] ?? '17:50'),
                        'isya' => $clean($timings['Isha'] ?? '18:55'),
                        'date' => $now->format('Y-m-d'),
                        'source' => 'aladhan',
                        'city' => 'Jakarta',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed fetching prayer times from Aladhan API: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Final fallback times for Jakarta
     */
    private function getDefaultTimes(string $dateStr): array
    {
        return [
            'imsak' => '04:15',
            'subuh' => '04:25',
            'terbit' => '05:35',
            'syuruq' => '05:35',
            'dhuha' => '06:00',
            'dzuhur' => '11:50',
            'ashar' => '15:05',
            'maghrib' => '17:52',
            'isya' => '19:02',
            'date' => $dateStr,
            'source' => 'fallback',
            'city' => 'KOTA JAKARTA',
        ];
    }
}
