<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\FinanceTransaction;
use App\Models\Media;
use App\Models\Mosque;
use App\Models\PrayerSchedule;
use App\Models\ServiceSchedule;
use App\Services\PrayerTimeService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TvDisplayController extends Controller
{
    protected function getEffectiveMode(Request $request, array $tvSettings): string
    {
        $preview = $request->query('preview') ?: $request->query('mode');
        $validModes = ['normal', 'jumat', 'media', 'laporan', 'kajian'];
        if ($preview && in_array($preview, $validModes, true)) {
            return $preview;
        }
        $activeMode = $tvSettings['display_mode'] ?? 'normal';
        return in_array($activeMode, $validModes, true) ? $activeMode : 'normal';
    }

    protected function applyModeSettings(string $mode, &$isFridayModeActive, &$showEventsSlide, &$showFinanceSlide, &$showOfficersSlide, &$events, &$financeSummary, &$officers, &$media)
    {
        if ($mode === 'jumat') {
            $isFridayModeActive = true;
            $showOfficersSlide = true;
            if ($officers instanceof \Illuminate\Support\Collection && $officers->isEmpty()) {
                $officers = collect([
                    (object) [
                        'prayer_name' => 'dzuhur',
                        'imam_name' => 'Ustadz H. Ahmad Fauzi',
                        'khatib_name' => 'Dr. K.H. M. Quraish Shihab',
                    ]
                ]);
            } elseif (is_array($officers) && empty($officers)) {
                $officers = [
                    [
                        'prayer_name' => 'dzuhur',
                        'imam_name' => 'Ustadz H. Ahmad Fauzi',
                        'khatib_name' => 'Dr. K.H. M. Quraish Shihab',
                    ]
                ];
            }
        } elseif ($mode === 'media') {
            $showEventsSlide = false;
            $showFinanceSlide = false;
            $showOfficersSlide = false;
        } elseif ($mode === 'laporan') {
            $showEventsSlide = false;
            $showOfficersSlide = false;
            $media = collect();
            $showFinanceSlide = true;
            $inc = is_array($financeSummary) ? ($financeSummary['income'] ?? 0) : 0;
            $exp = is_array($financeSummary) ? ($financeSummary['expense'] ?? 0) : 0;
            if ($inc === 0 && $exp === 0) {
                $financeSummary = [
                    'income' => 12500000,
                    'expense' => 4500000,
                    'net' => 8000000,
                ];
            }
        } elseif ($mode === 'kajian') {
            $showFinanceSlide = false;
            $showOfficersSlide = false;
            $media = collect();
            $showEventsSlide = true;
            $eventsCollection = $events instanceof \Illuminate\Support\Collection ? $events : collect($events);
            if ($eventsCollection->isEmpty()) {
                $sampleEvent = (object) [
                    'title' => 'Kajian Spesial Akhir Pekan: Membumikan Al-Quran',
                    'start_at' => now()->addDays(1),
                    'location' => 'Aula Utama Masjid',
                ];
                $events = $events instanceof \Illuminate\Support\Collection ? collect([$sampleEvent]) : [$sampleEvent];
            }
        }
    }

    public function index(Request $request, PrayerTimeService $prayerTimeService)
    {
        $mosqueSlug = $request->query('mosque');
        $mosque = null;

        if ($mosqueSlug) {
            $mosque = Mosque::where('slug', $mosqueSlug)->where('is_active', true)->first();
        }

        if (! $mosque) {
            $mosque = Mosque::where('is_active', true)->first();
        }

        if (! $mosque) {
            $mosque = new Mosque([
                'name' => 'Masjid Utama',
                'address' => 'Jl. Raya Masjid No. 1',
                'city_id' => PrayerTimeService::DEFAULT_CITY_ID,
                'settings' => [],
            ]);
        }

        $cityId = (string) ($mosque->city_id ?? PrayerTimeService::DEFAULT_CITY_ID);
        $prayerTimes = $prayerTimeService->getTodayPrayerTimes($cityId);

        $media = Media::where('mosque_id', $mosque->id ?? 0)
            ->where('is_active', true)
            ->orderBy('order')
            ->get();

        if ($media->isEmpty()) {
            $media = collect([
                (object) ['url' => asset('images/tv/browse-1.jpg'), 'title' => 'Slide 1'],
                (object) ['url' => asset('images/tv/browse-2.jpg'), 'title' => 'Slide 2'],
            ]);
        }

        $announcements = Announcement::where('mosque_id', $mosque->id ?? 0)
            ->where('status', 'published')
            ->latest('published_at')
            ->take(5)
            ->get();

        $settings = $mosque->settings ?? [];
        $tvSettings = is_array($settings) ? ($settings['tv'] ?? []) : [];
        $activeMode = $tvSettings['display_mode'] ?? 'normal';
        $validModes = ['normal', 'jumat', 'media', 'laporan', 'kajian'];
        if (!in_array($activeMode, $validModes, true)) {
            $activeMode = 'normal';
        }
        $tvSettings['display_mode'] = $activeMode;

        $infoToggles = $tvSettings['info_slides'] ?? [];
        $showEventsSlide = $infoToggles['events'] ?? true;
        $showFinanceSlide = $infoToggles['finance'] ?? true;
        $showOfficersSlide = $infoToggles['officers'] ?? true;
        $slideInterval = max(5, min(120, $tvSettings['slide_interval_seconds'] ?? 10));

        $simDate = $request->query('simulate_date');
        $forceDay = $request->query('force_day');
        if ($simDate) {
            $currentDate = Carbon::parse($simDate);
        } else {
            $currentDate = now(PrayerTimeService::TIMEZONE);
        }
        $isFriday = $forceDay !== null ? ((int)$forceDay === 5) : ($currentDate->dayOfWeek === Carbon::FRIDAY);
        $jumatMode = $tvSettings['jumat_mode'] ?? true;
        $isFridayModeActive = $isFriday && $jumatMode;
        $jumatMinutes = $tvSettings['jumat_minutes'] ?? 60;

        $events = collect();
        if ($showEventsSlide) {
            $events = Event::where('mosque_id', $mosque->id ?? 0)
                ->where('status', 'published')
                ->where('start_at', '>=', now())
                ->where('start_at', '<=', now()->addDays(7))
                ->orderBy('start_at')
                ->take(4)
                ->get();
        }

        $financeSummary = [];
        if ($showFinanceSlide) {
            $rawFinance = FinanceTransaction::where('mosque_id', $mosque->id ?? 0)
                ->where('status', 'approved')
                ->where('transaction_date', '>=', now()->subDays(30))
                ->get()
                ->groupBy('entry_type')
                ->map(function ($items) {
                    return [
                        'total' => $items->sum('amount'),
                        'count' => $items->count(),
                    ];
                });
            $incomeTotal = $rawFinance['income']['total'] ?? 0;
            $expenseTotal = $rawFinance['expense']['total'] ?? 0;
            $net = $incomeTotal - $expenseTotal;
            $financeSummary = [
                'income' => $incomeTotal,
                'expense' => $expenseTotal,
                'net' => $net,
                'raw' => $rawFinance,
            ];
        }

        $officers = collect();
        if ($showOfficersSlide) {
            $officers = PrayerSchedule::where('mosque_id', $mosque->id ?? 0)
                ->whereDate('schedule_date', today())
                ->where('status', 'published')
                ->get();
            if ($officers->isEmpty()) {
                $officers = ServiceSchedule::where('mosque_id', $mosque->id ?? 0)
                    ->whereDate('scheduled_at', today())
                    ->where('status', 'published')
                    ->get();
            }
        }

        $effectiveMode = $this->getEffectiveMode($request, $tvSettings);
        $this->applyModeSettings($effectiveMode, $isFridayModeActive, $showEventsSlide, $showFinanceSlide, $showOfficersSlide, $events, $financeSummary, $officers, $media);

        $runningTextOverride = $tvSettings['running_text'] ?? null;
        if ($runningTextOverride) {
            $runningText = $runningTextOverride;
        } elseif ($announcements->isNotEmpty()) {
            $runningText = $announcements->pluck('title')->implode(' • ');
        } else {
            $runningText = 'Ahlan wa sahlan, selamat datang di '.($mosque->name ?? 'Masjid Utama').'. Mohon jaga ketenangan dan kebersihan masjid.';
        }

        return view('public.tv.index', [
            'mosque' => $mosque,
            'prayerTimes' => $prayerTimes,
            'media' => $media,
            'announcements' => $announcements,
            'runningText' => $runningText,
            'tvSettings' => $tvSettings,
            'events' => $events,
            'financeSummary' => $financeSummary,
            'officers' => $officers,
            'slideInterval' => $slideInterval,
            'isFridayMode' => $isFridayModeActive,
            'jumatMinutes' => $jumatMinutes,
            'activeMode' => $activeMode,
            'effectiveMode' => $effectiveMode,
        ]);
    }

    public function data(Request $request, PrayerTimeService $prayerTimeService): JsonResponse
    {
        $mosqueSlug = $request->query('mosque');
        $mosque = null;

        if ($mosqueSlug) {
            $mosque = Mosque::where('slug', $mosqueSlug)->where('is_active', true)->first();
        }

        if (! $mosque) {
            $mosque = Mosque::where('is_active', true)->first();
        }

        $cityId = (string) ($mosque?->city_id ?? PrayerTimeService::DEFAULT_CITY_ID);
        $prayerTimes = $prayerTimeService->getTodayPrayerTimes($cityId);
        $info = $prayerTimeService->getPrayerWindowInfo($prayerTimes);

        $settings = $mosque?->settings ?? [];
        $tvSettings = is_array($settings) ? ($settings['tv'] ?? []) : [];
        $activeMode = $tvSettings['display_mode'] ?? 'normal';
        $validModes = ['normal', 'jumat', 'media', 'laporan', 'kajian'];
        if (!in_array($activeMode, $validModes, true)) {
            $activeMode = 'normal';
        }
        $tvSettings['display_mode'] = $activeMode;

        $infoToggles = $tvSettings['info_slides'] ?? [];
        $showEventsSlide = $infoToggles['events'] ?? true;
        $showFinanceSlide = $infoToggles['finance'] ?? true;
        $showOfficersSlide = $infoToggles['officers'] ?? true;

        $simDate = $request->query('simulate_date');
        $forceDay = $request->query('force_day');
        if ($simDate) {
            $currentDate = Carbon::parse($simDate);
        } else {
            $currentDate = now(PrayerTimeService::TIMEZONE);
        }
        $isFriday = $forceDay !== null ? ((int)$forceDay === 5) : ($currentDate->dayOfWeek === Carbon::FRIDAY);
        $jumatMode = $tvSettings['jumat_mode'] ?? true;
        $isFridayModeActive = $isFriday && $jumatMode;
        $jumatMinutes = $tvSettings['jumat_minutes'] ?? 60;

        $events = collect();
        if ($showEventsSlide) {
            $events = Event::where('mosque_id', $mosque?->id ?? 0)
                ->where('status', 'published')
                ->where('start_at', '>=', now())
                ->where('start_at', '<=', now()->addDays(7))
                ->orderBy('start_at')
                ->take(4)
                ->get();
        }

        $financeSummary = [];
        if ($showFinanceSlide) {
            $rawFinance = FinanceTransaction::where('mosque_id', $mosque?->id ?? 0)
                ->where('status', 'approved')
                ->where('transaction_date', '>=', now()->subDays(30))
                ->get()
                ->groupBy('entry_type')
                ->map(function ($items) {
                    return [
                        'total' => $items->sum('amount'),
                        'count' => $items->count(),
                    ];
                });
            $incomeTotal = $rawFinance['income']['total'] ?? 0;
            $expenseTotal = $rawFinance['expense']['total'] ?? 0;
            $net = $incomeTotal - $expenseTotal;
            $financeSummary = [
                'income' => $incomeTotal,
                'expense' => $expenseTotal,
                'net' => $net,
            ];
        }

        $officers = collect();
        if ($showOfficersSlide) {
            $officers = PrayerSchedule::where('mosque_id', $mosque?->id ?? 0)
                ->whereDate('schedule_date', today())
                ->where('status', 'published')
                ->get();
            if ($officers->isEmpty()) {
                $officers = ServiceSchedule::where('mosque_id', $mosque?->id ?? 0)
                    ->whereDate('scheduled_at', today())
                    ->where('status', 'published')
                    ->get();
            }
        }

        $media = Media::where('mosque_id', $mosque?->id ?? 0)
            ->where('is_active', true)
            ->orderBy('order')
            ->get();
        if ($media->isEmpty()) {
            $media = collect([
                ['url' => asset('images/tv/browse-1.jpg'), 'title' => 'Slide 1'],
                ['url' => asset('images/tv/browse-2.jpg'), 'title' => 'Slide 2'],
            ]);
        }

        $effectiveMode = $this->getEffectiveMode($request, $tvSettings);
        $this->applyModeSettings($effectiveMode, $isFridayModeActive, $showEventsSlide, $showFinanceSlide, $showOfficersSlide, $events, $financeSummary, $officers, $media);

        return response()->json([
            'status' => 'success',
            'mosque' => $mosque,
            'prayer_times' => $prayerTimes,
            'info' => $info,
            'server_time' => now(PrayerTimeService::TIMEZONE)->format('Y-m-d H:i:s'),
            'timezone' => PrayerTimeService::TIMEZONE,
            'events' => $events,
            'finance_summary' => $financeSummary,
            'officers' => $officers,
            'media' => $media,
            'tv_settings' => $tvSettings,
            'is_friday_mode' => $isFridayModeActive,
            'jumat_minutes' => $jumatMinutes,
            'active_mode' => $activeMode,
            'effective_mode' => $effectiveMode,
        ]);
    }
}
