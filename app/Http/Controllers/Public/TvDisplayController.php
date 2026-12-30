<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\FinanceAccount;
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

    protected function buildCategoryBreakdown($transactions, string $entryType, int $limit = 4): array
    {
        $items = $transactions->where('entry_type', $entryType);
        $grandTotal = (float) $items->sum('amount');
        if ($items->isEmpty() || $grandTotal <= 0) {
            return [];
        }

        $grouped = $items
            ->groupBy(fn ($tx) => $tx->category?->name ?? ($entryType === 'expense' ? 'Operasional Lainnya' : 'Pemasukan Lainnya'))
            ->map(fn ($group, $name) => [
                'name' => (string) $name,
                'total' => (float) $group->sum('amount'),
                'count' => (int) $group->count(),
            ])
            ->sortByDesc('total')
            ->values();

        if ($grouped->count() > $limit) {
            $top = $grouped->take($limit - 1)->values();
            $rest = $grouped->slice($limit - 1);
            $top->push([
                'name' => 'Lainnya',
                'total' => (float) $rest->sum('total'),
                'count' => (int) $rest->sum('count'),
            ]);
            $grouped = $top;
        }

        return $grouped->map(function (array $row) use ($grandTotal) {
            return [
                'name' => $row['name'],
                'total' => $row['total'],
                'count' => $row['count'],
                'pct' => (int) round(($row['total'] / $grandTotal) * 100),
            ];
        })->values()->all();
    }

    protected function buildFinanceStats(?Mosque $mosque, string $effectiveMode, bool $showFinanceSlide): array
    {
        if (! $showFinanceSlide && $effectiveMode !== 'laporan') {
            return [];
        }

        $mosqueId = $mosque?->id ?? 0;
        $settings = is_array($mosque?->settings) ? $mosque->settings : [];
        $donationInfo = [
            'bank_name' => $settings['donation_bank_name'] ?? null,
            'account_number' => $settings['donation_account_number'] ?? null,
            'account_holder' => $settings['donation_account_holder'] ?? null,
            'qris_url' => $settings['donation_qris_url'] ?? null,
        ];

        $accounts = $mosqueId
            ? FinanceAccount::where('mosque_id', $mosqueId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'account_type', 'opening_balance'])
            : collect();
        $openingBalance = (float) $accounts->sum('opening_balance');

        $allApproved = $mosqueId
            ? FinanceTransaction::with('category:id,name')
                ->where('mosque_id', $mosqueId)
                ->where('status', 'approved')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->get(['id', 'finance_account_id', 'finance_category_id', 'entry_type', 'title', 'amount', 'transaction_date'])
            : collect();

        $totalIncomeAll = (float) $allApproved->where('entry_type', 'income')->sum('amount');
        $totalExpenseAll = (float) $allApproved->where('entry_type', 'expense')->sum('amount');
        $balance = $openingBalance + $totalIncomeAll - $totalExpenseAll;

        $cutoff30 = now()->subDays(30)->startOfDay();
        $recent30 = $allApproved->filter(function ($tx) use ($cutoff30) {
            return $tx->transaction_date && Carbon::parse($tx->transaction_date)->greaterThanOrEqualTo($cutoff30);
        });

        $incomeItems30 = $recent30->where('entry_type', 'income');
        $expenseItems30 = $recent30->where('entry_type', 'expense');
        $incomeTotal = (float) $incomeItems30->sum('amount');
        $expenseTotal = (float) $expenseItems30->sum('amount');
        $net = $incomeTotal - $expenseTotal;
        $txCount = $recent30->count();

        $totalFlow = $incomeTotal + $expenseTotal;
        if ($totalFlow > 0) {
            $incomeRatioPct = (int) round(($incomeTotal / $totalFlow) * 100);
            $expenseRatioPct = max(0, 100 - $incomeRatioPct);
        } else {
            $incomeRatioPct = 50;
            $expenseRatioPct = 50;
        }

        // Category breakdowns (prefer 30d; fallback to cumulative if 30d empty)
        $expensePeriodLabel = $expenseItems30->isNotEmpty() ? '30 Hari' : 'Kumulatif';
        $incomePeriodLabel = $incomeItems30->isNotEmpty() ? '30 Hari' : 'Kumulatif';
        $expenseCategories = $this->buildCategoryBreakdown(
            $expenseItems30->isNotEmpty() ? $recent30 : $allApproved,
            'expense',
            4
        );
        $incomeCategories = $this->buildCategoryBreakdown(
            $incomeItems30->isNotEmpty() ? $recent30 : $allApproved,
            'income',
            4
        );

        // Per-account balances
        $accountBalances = $accounts->take(4)->map(function (FinanceAccount $acc) use ($allApproved) {
            $accTx = $allApproved->where('finance_account_id', $acc->id);
            $accIn = (float) $accTx->where('entry_type', 'income')->sum('amount');
            $accOut = (float) $accTx->where('entry_type', 'expense')->sum('amount');
            return [
                'name' => $acc->name,
                'type' => $acc->account_type ?: 'cash',
                'balance' => (float) ($acc->opening_balance + $accIn - $accOut),
            ];
        })->values()->all();

        // Recent approved expenses (latest 4)
        $recentExpenses = $allApproved->where('entry_type', 'expense')->take(4)->map(function ($tx) {
            return [
                'title' => (string) $tx->title,
                'category' => (string) ($tx->category?->name ?? 'Operasional'),
                'amount' => (float) $tx->amount,
                'date_label' => $tx->transaction_date
                    ? Carbon::parse($tx->transaction_date)->locale('id')->translatedFormat('d M')
                    : '-',
            ];
        })->values()->all();

        // 4 weekly buckets (oldest to newest over last 28 days)
        $weeklyRaw = [];
        $maxBucket = 0.0;
        for ($i = 3; $i >= 0; $i--) {
            $start = now()->subDays(($i + 1) * 7 - 1)->startOfDay();
            $end = now()->subDays($i * 7)->endOfDay();
            $weekItems = $allApproved->filter(function ($tx) use ($start, $end) {
                if (! $tx->transaction_date) {
                    return false;
                }
                $d = Carbon::parse($tx->transaction_date);
                return $d->betweenIncluded($start, $end);
            });
            $wInc = (float) $weekItems->where('entry_type', 'income')->sum('amount');
            $wExp = (float) $weekItems->where('entry_type', 'expense')->sum('amount');
            $maxBucket = max($maxBucket, $wInc, $wExp);
            $weeklyRaw[] = [
                'label' => 'Mg ' . (4 - $i),
                'income' => $wInc,
                'expense' => $wExp,
            ];
        }

        $divisor = $maxBucket > 0 ? $maxBucket : 1.0;
        $weeklyBars = array_map(function (array $row) use ($divisor) {
            return [
                'label' => $row['label'],
                'income' => $row['income'],
                'expense' => $row['expense'],
                'income_pct' => $row['income'] > 0 ? max(8, (int) round(($row['income'] / $divisor) * 100)) : 0,
                'expense_pct' => $row['expense'] > 0 ? max(8, (int) round(($row['expense'] / $divisor) * 100)) : 0,
            ];
        }, $weeklyRaw);

        $rawFinance = $recent30->groupBy('entry_type')->map(function ($items) {
            return [
                'total' => $items->sum('amount'),
                'count' => $items->count(),
            ];
        });

        return [
            'has_transactions' => $allApproved->isNotEmpty(),
            'balance' => $balance,
            'income' => $incomeTotal,
            'expense' => $expenseTotal,
            'net' => $net,
            'tx_count' => $txCount,
            'income_tx_count' => (int) $incomeItems30->count(),
            'expense_tx_count' => (int) $expenseItems30->count(),
            'income_ratio_pct' => $incomeRatioPct,
            'expense_ratio_pct' => $expenseRatioPct,
            'category_period_label' => ($expensePeriodLabel === '30 Hari' && $incomePeriodLabel === '30 Hari') ? '30 Hari' : 'Kumulatif',
            'expense_period_label' => $expensePeriodLabel,
            'income_period_label' => $incomePeriodLabel,
            'expense_categories' => $expenseCategories,
            'income_categories' => $incomeCategories,
            'account_balances' => $accountBalances,
            'recent_expenses' => $recentExpenses,
            'weekly_bars' => $weeklyBars,
            'donation' => $donationInfo,
            'raw' => $rawFinance,
        ];
    }

    protected function buildSpotlightPayload(?Mosque $mosque, array $tvSettings, $events, $officers, $media, string $effectiveMode): array
    {
        $eventsCollection = $events instanceof \Illuminate\Support\Collection ? $events : collect($events);
        $officersCollection = $officers instanceof \Illuminate\Support\Collection ? $officers : collect($officers);
        $mediaCollection = $media instanceof \Illuminate\Support\Collection ? $media : collect($media);

        $firstMediaUrl = null;
        if ($mediaCollection->isNotEmpty()) {
            $firstItem = $mediaCollection->first();
            $firstMediaUrl = is_object($firstItem) ? ($firstItem->url ?? null) : ($firstItem['url'] ?? null);
        }

        // Kajian spotlight
        $kajianCfg = is_array($tvSettings['kajian_spotlight'] ?? null) ? $tvSettings['kajian_spotlight'] : [];
        $firstEvent = $eventsCollection->first();
        $eventScheduleFallback = null;
        if ($firstEvent) {
            $startLabel = ! empty($firstEvent->start_at)
                ? Carbon::parse($firstEvent->start_at)->locale('id')->translatedFormat('l, d M Y • H:i') . ' WIB'
                : null;
            $locLabel = $firstEvent->location ?? null;
            $eventScheduleFallback = collect([$startLabel, $locLabel])->filter()->implode(' — ');
        }

        $kajianSpotlight = [
            'title' => filled($kajianCfg['title'] ?? null)
                ? $kajianCfg['title']
                : ($firstEvent->title ?? 'Pengajian Rutin & Kajian Kitab'),
            'subtitle' => filled($kajianCfg['subtitle'] ?? null)
                ? $kajianCfg['subtitle']
                : (filled($firstEvent->notes ?? null) ? \Illuminate\Support\Str::limit($firstEvent->notes, 110) : 'Kitab Fathul Majid — Penjelasan Lengkap Kitab Tauhid'),
            'speaker_name' => filled($kajianCfg['speaker_name'] ?? null)
                ? $kajianCfg['speaker_name']
                : ($firstEvent->pic_name ?? 'Ustadz Pemateri Tamu'),
            'speaker_role' => filled($kajianCfg['speaker_role'] ?? null)
                ? $kajianCfg['speaker_role']
                : 'Pemateri',
            'schedule_text' => filled($kajianCfg['schedule_text'] ?? null)
                ? $kajianCfg['schedule_text']
                : ($eventScheduleFallback ?: 'Ahad Ba\'da Subuh • Aula Utama Masjid'),
            'speaker_photo_url' => filled($kajianCfg['speaker_photo_url'] ?? null) ? $kajianCfg['speaker_photo_url'] : null,
            'poster_image_url' => filled($kajianCfg['poster_image_url'] ?? null) ? $kajianCfg['poster_image_url'] : null,
            'bg_image_url' => $firstMediaUrl ?: asset('images/tv/browse-2.jpg'),
        ];

        // Jumat spotlight
        $jumatCfg = is_array($tvSettings['jumat_spotlight'] ?? null) ? $tvSettings['jumat_spotlight'] : [];
        $jumatOfficer = $officersCollection->first(function ($off) {
            $name = strtolower((string) ($off->prayer_name ?? ($off['prayer_name'] ?? '')));
            return in_array($name, ['dzuhur', 'jumat'], true);
        }) ?? $officersCollection->first();

        $officerTitle = null;
        $officerKhatib = null;
        $officerImam = null;
        $officerMuadzin = null;
        if ($jumatOfficer) {
            $officerTitle = is_object($jumatOfficer) ? ($jumatOfficer->notes ?? null) : ($jumatOfficer['notes'] ?? null);
            $officerKhatib = is_object($jumatOfficer) ? ($jumatOfficer->khatib_name ?? null) : ($jumatOfficer['khatib_name'] ?? null);
            $officerImam = is_object($jumatOfficer) ? ($jumatOfficer->imam_name ?? $jumatOfficer->person_name ?? null) : ($jumatOfficer['imam_name'] ?? $jumatOfficer['person_name'] ?? null);
            $officerMuadzin = is_object($jumatOfficer) ? ($jumatOfficer->muadzin_name ?? null) : ($jumatOfficer['muadzin_name'] ?? null);
        }

        $jumatSpotlight = [
            'title' => filled($jumatCfg['khutbah_title'] ?? null)
                ? $jumatCfg['khutbah_title']
                : (filled($officerTitle) ? \Illuminate\Support\Str::limit($officerTitle, 110) : 'Khutbah Jumat : Menjaga Lisan & Ukhuwah'),
            'khatib_name' => filled($jumatCfg['khatib_name'] ?? null)
                ? $jumatCfg['khatib_name']
                : ($officerKhatib ?: 'Dr. K.H. M. Quraish Shihab'),
            'imam_name' => filled($jumatCfg['imam_name'] ?? null)
                ? $jumatCfg['imam_name']
                : ($officerImam ?: 'Ustadz H. Ahmad Fauzi'),
            'muadzin_name' => filled($jumatCfg['muadzin_name'] ?? null)
                ? $jumatCfg['muadzin_name']
                : ($officerMuadzin ?: '-'),
            'khatib_photo_url' => filled($jumatCfg['khatib_photo_url'] ?? null) ? $jumatCfg['khatib_photo_url'] : null,
            'bg_image_url' => $firstMediaUrl ?: asset('images/tv/browse-1.jpg'),
        ];

        return [
            'mode' => $effectiveMode,
            'kajian' => $kajianSpotlight,
            'jumat' => $jumatSpotlight,
            'contact_badge' => [
                'phone' => $mosque?->phone ?: null,
                'email' => $mosque?->email ?: null,
                'slug' => $mosque?->slug ?: null,
            ],
        ];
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
                        'muadzin_name' => 'Bilal Al-Hafidz',
                    ],
                ]);
            } elseif (is_array($officers) && empty($officers)) {
                $officers = [
                    [
                        'prayer_name' => 'dzuhur',
                        'imam_name' => 'Ustadz H. Ahmad Fauzi',
                        'khatib_name' => 'Dr. K.H. M. Quraish Shihab',
                        'muadzin_name' => 'Bilal Al-Hafidz',
                    ],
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
            if (! ($financeSummary['has_transactions'] ?? false) && $inc == 0 && $exp == 0) {
                $donation = is_array($financeSummary) ? ($financeSummary['donation'] ?? []) : [];
                $financeSummary = [
                    'has_transactions' => true,
                    'balance' => 48500000,
                    'income' => 12500000,
                    'expense' => 4500000,
                    'net' => 8000000,
                    'tx_count' => 24,
                    'income_tx_count' => 16,
                    'expense_tx_count' => 8,
                    'income_ratio_pct' => 74,
                    'expense_ratio_pct' => 26,
                    'category_period_label' => '30 Hari',
                    'expense_period_label' => '30 Hari',
                    'income_period_label' => '30 Hari',
                    'expense_categories' => [
                        ['name' => 'Listrik, Air & Internet', 'total' => 1650000, 'count' => 4, 'pct' => 37],
                        ['name' => 'Kebersihan & Insentif Marbot', 'total' => 1350000, 'count' => 3, 'pct' => 30],
                        ['name' => 'Konsumsi & Operasional Kajian', 'total' => 950000, 'count' => 6, 'pct' => 21],
                        ['name' => 'Pemeliharaan Sarana Masjid', 'total' => 550000, 'count' => 2, 'pct' => 12],
                    ],
                    'income_categories' => [
                        ['name' => 'Infaq Shalat Jumat', 'total' => 6200000, 'count' => 4, 'pct' => 50],
                        ['name' => 'Transfer Bank & QRIS Jamaah', 'total' => 4100000, 'count' => 11, 'pct' => 33],
                        ['name' => 'Kotak Amal Harian', 'total' => 2200000, 'count' => 9, 'pct' => 17],
                    ],
                    'account_balances' => [
                        ['name' => 'Rekening Bank Syariah', 'type' => 'bank', 'balance' => 41200000],
                        ['name' => 'Kas Tunai Bendahara', 'type' => 'cash', 'balance' => 7300000],
                    ],
                    'recent_expenses' => [
                        ['title' => 'Pembayaran Tagihan Listrik PLN', 'category' => 'Listrik, Air & Internet', 'amount' => 1150000, 'date_label' => '28 Des'],
                        ['title' => 'Insentif Kebersihan & Marbot', 'category' => 'Kebersihan & Insentif Marbot', 'amount' => 900000, 'date_label' => '25 Des'],
                        ['title' => 'Konsumsi Kajian Ahad Subuh', 'category' => 'Konsumsi & Operasional Kajian', 'amount' => 450000, 'date_label' => '22 Des'],
                        ['title' => 'Servis AC & Kipas Ruang Utama', 'category' => 'Pemeliharaan Sarana Masjid', 'amount' => 550000, 'date_label' => '19 Des'],
                    ],
                    'weekly_bars' => [
                        ['label' => 'Mg 1', 'income' => 2800000, 'expense' => 1100000, 'income_pct' => 70, 'expense_pct' => 28],
                        ['label' => 'Mg 2', 'income' => 3200000, 'expense' => 1400000, 'income_pct' => 80, 'expense_pct' => 35],
                        ['label' => 'Mg 3', 'income' => 2500000, 'expense' => 900000, 'income_pct' => 63, 'expense_pct' => 23],
                        ['label' => 'Mg 4', 'income' => 4000000, 'expense' => 1100000, 'income_pct' => 100, 'expense_pct' => 28],
                    ],
                    'donation' => $donation,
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
                    'pic_name' => 'Ustadz Pemateri Tamu',
                    'notes' => 'Kitab Fathul Majid — Penjelasan Lengkap Kitab Tauhid',
                ];
                $events = $events instanceof \Illuminate\Support\Collection ? collect([$sampleEvent]) : [$sampleEvent];
            }
        }
    }

    protected function resolveRunningText(?Mosque $mosque, array $tvSettings, $announcements): string
    {
        $runningTextOverride = $tvSettings['running_text'] ?? null;
        if ($runningTextOverride) {
            return (string) $runningTextOverride;
        }
        if ($announcements->isNotEmpty()) {
            return (string) $announcements->pluck('title')->implode(' • ');
        }

        return 'Ahlan wa sahlan, selamat datang di ' . ($mosque?->name ?? 'Masjid Utama') . '. Mohon jaga ketenangan dan kebersihan masjid.';
    }

    protected function computeStateHash(array $payload): string
    {
        return md5(json_encode($payload) ?: '');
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

        $rawFirstMedia = $media->isNotEmpty() ? $media : collect([
            (object) ['url' => asset('images/tv/browse-1.jpg'), 'title' => 'Slide 1'],
            (object) ['url' => asset('images/tv/browse-2.jpg'), 'title' => 'Slide 2'],
        ]);

        if ($media->isEmpty()) {
            $media = $rawFirstMedia;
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
        if (! in_array($activeMode, $validModes, true)) {
            $activeMode = 'normal';
        }
        $tvSettings['display_mode'] = $activeMode;

        $effectiveMode = $this->getEffectiveMode($request, $tvSettings);

        $infoToggles = $tvSettings['info_slides'] ?? [];
        $showEventsSlide = $infoToggles['events'] ?? false;
        $showFinanceSlide = $infoToggles['finance'] ?? true;
        $showOfficersSlide = $infoToggles['officers'] ?? false;
        $slideInterval = max(5, min(120, $tvSettings['slide_interval_seconds'] ?? 10));

        $simDate = $request->query('simulate_date');
        $forceDay = $request->query('force_day');
        try {
            $currentDate = $simDate ? Carbon::parse($simDate) : now(PrayerTimeService::TIMEZONE);
        } catch (\Throwable) {
            $currentDate = now(PrayerTimeService::TIMEZONE);
        }
        $isFriday = $forceDay !== null ? ((int) $forceDay === 5) : ($currentDate->dayOfWeek === Carbon::FRIDAY);
        $jumatMode = $tvSettings['jumat_mode'] ?? true;
        $isFridayModeActive = $isFriday && $jumatMode;
        $jumatMinutes = $tvSettings['jumat_minutes'] ?? 60;

        $events = collect();
        if ($showEventsSlide || $effectiveMode === 'kajian') {
            $events = Event::where('mosque_id', $mosque->id ?? 0)
                ->where('status', 'published')
                ->where('start_at', '>=', now())
                ->where('start_at', '<=', now()->addDays(7))
                ->orderBy('start_at')
                ->take(4)
                ->get();
        }

        $financeSummary = $this->buildFinanceStats($mosque, $effectiveMode, $showFinanceSlide);

        $officers = collect();
        if ($showOfficersSlide || $effectiveMode === 'jumat') {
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

        $this->applyModeSettings($effectiveMode, $isFridayModeActive, $showEventsSlide, $showFinanceSlide, $showOfficersSlide, $events, $financeSummary, $officers, $media);

        $spotlight = $this->buildSpotlightPayload($mosque, $tvSettings, $events, $officers, $rawFirstMedia, $effectiveMode);
        $runningText = $this->resolveRunningText($mosque, $tvSettings, $announcements);

        $hashFinance = is_array($financeSummary) ? $financeSummary : [];
        unset($hashFinance['raw']);
        $stateHash = $this->computeStateHash([
            'active_mode' => $activeMode,
            'effective_mode' => $effectiveMode,
            'is_friday_mode' => $isFridayModeActive,
            'jumat_minutes' => $jumatMinutes,
            'running_text' => $runningText,
            'mosque_name' => $mosque->name ?? null,
            'mosque_address' => $mosque->address ?? null,
            'city' => $prayerTimes['city'] ?? null,
            'prayer_times' => $prayerTimes,
            'tv_settings' => [
                'adzan_seconds' => $tvSettings['adzan_seconds'] ?? 180,
                'iqomah_minutes' => $tvSettings['iqomah_minutes'] ?? null,
                'sholat_minutes' => $tvSettings['sholat_minutes'] ?? 10,
                'slide_interval_seconds' => $slideInterval,
                'info_slides' => $tvSettings['info_slides'] ?? null,
                'sound_enabled' => $tvSettings['sound_enabled'] ?? false,
                'prebeep_seconds' => $tvSettings['prebeep_seconds'] ?? 300,
                'beep_volume' => $tvSettings['beep_volume'] ?? 0.5,
            ],
            'media' => $media,
            'finance_summary' => $hashFinance,
            'events' => $events,
            'officers' => $officers,
            'spotlight' => $spotlight,
        ]);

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
            'spotlight' => $spotlight,
            'slideInterval' => $slideInterval,
            'isFridayMode' => $isFridayModeActive,
            'jumatMinutes' => $jumatMinutes,
            'activeMode' => $activeMode,
            'effectiveMode' => $effectiveMode,
            'stateHash' => $stateHash,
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
        if (! in_array($activeMode, $validModes, true)) {
            $activeMode = 'normal';
        }
        $tvSettings['display_mode'] = $activeMode;

        $effectiveMode = $this->getEffectiveMode($request, $tvSettings);

        $infoToggles = $tvSettings['info_slides'] ?? [];
        $showEventsSlide = $infoToggles['events'] ?? false;
        $showFinanceSlide = $infoToggles['finance'] ?? true;
        $showOfficersSlide = $infoToggles['officers'] ?? false;
        $slideInterval = max(5, min(120, $tvSettings['slide_interval_seconds'] ?? 10));

        $announcements = Announcement::where('mosque_id', $mosque?->id ?? 0)
            ->where('status', 'published')
            ->latest('published_at')
            ->take(5)
            ->get();

        $simDate = $request->query('simulate_date');
        $forceDay = $request->query('force_day');
        try {
            $currentDate = $simDate ? Carbon::parse($simDate) : now(PrayerTimeService::TIMEZONE);
        } catch (\Throwable) {
            $currentDate = now(PrayerTimeService::TIMEZONE);
        }
        $isFriday = $forceDay !== null ? ((int) $forceDay === 5) : ($currentDate->dayOfWeek === Carbon::FRIDAY);
        $jumatMode = $tvSettings['jumat_mode'] ?? true;
        $isFridayModeActive = $isFriday && $jumatMode;
        $jumatMinutes = $tvSettings['jumat_minutes'] ?? 60;

        $events = collect();
        if ($showEventsSlide || $effectiveMode === 'kajian') {
            $events = Event::where('mosque_id', $mosque?->id ?? 0)
                ->where('status', 'published')
                ->where('start_at', '>=', now())
                ->where('start_at', '<=', now()->addDays(7))
                ->orderBy('start_at')
                ->take(4)
                ->get();
        }

        $financeSummary = $this->buildFinanceStats($mosque, $effectiveMode, $showFinanceSlide);

        $officers = collect();
        if ($showOfficersSlide || $effectiveMode === 'jumat') {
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

        $rawFirstMedia = $media->isNotEmpty() ? $media : collect([
            ['url' => asset('images/tv/browse-1.jpg'), 'title' => 'Slide 1'],
            ['url' => asset('images/tv/browse-2.jpg'), 'title' => 'Slide 2'],
        ]);

        if ($media->isEmpty()) {
            $media = $rawFirstMedia;
        }

        $this->applyModeSettings($effectiveMode, $isFridayModeActive, $showEventsSlide, $showFinanceSlide, $showOfficersSlide, $events, $financeSummary, $officers, $media);

        $spotlight = $this->buildSpotlightPayload($mosque, $tvSettings, $events, $officers, $rawFirstMedia, $effectiveMode);

        // Remove raw groupBy collection from JSON payload for cleanliness
        if (is_array($financeSummary) && array_key_exists('raw', $financeSummary)) {
            unset($financeSummary['raw']);
        }

        $runningText = $this->resolveRunningText($mosque, $tvSettings, $announcements);
        $stateHash = $this->computeStateHash([
            'active_mode' => $activeMode,
            'effective_mode' => $effectiveMode,
            'is_friday_mode' => $isFridayModeActive,
            'jumat_minutes' => $jumatMinutes,
            'running_text' => $runningText,
            'mosque_name' => $mosque?->name,
            'mosque_address' => $mosque?->address,
            'city' => $prayerTimes['city'] ?? null,
            'prayer_times' => $prayerTimes,
            'tv_settings' => [
                'adzan_seconds' => $tvSettings['adzan_seconds'] ?? 180,
                'iqomah_minutes' => $tvSettings['iqomah_minutes'] ?? null,
                'sholat_minutes' => $tvSettings['sholat_minutes'] ?? 10,
                'slide_interval_seconds' => $slideInterval,
                'info_slides' => $tvSettings['info_slides'] ?? null,
                'sound_enabled' => $tvSettings['sound_enabled'] ?? false,
                'prebeep_seconds' => $tvSettings['prebeep_seconds'] ?? 300,
                'beep_volume' => $tvSettings['beep_volume'] ?? 0.5,
            ],
            'media' => $media,
            'finance_summary' => $financeSummary,
            'events' => $events,
            'officers' => $officers,
            'spotlight' => $spotlight,
        ]);

        return response()->json([
            'status' => 'success',
            'mosque' => $mosque,
            'prayer_times' => $prayerTimes,
            'info' => $info,
            'server_time' => now(PrayerTimeService::TIMEZONE)->format('Y-m-d H:i:s'),
            'timezone' => PrayerTimeService::TIMEZONE,
            'running_text' => $runningText,
            'state_hash' => $stateHash,
            'events' => $events,
            'finance_summary' => $financeSummary,
            'officers' => $officers,
            'media' => $media,
            'spotlight' => $spotlight,
            'tv_settings' => $tvSettings,
            'is_friday_mode' => $isFridayModeActive,
            'jumat_minutes' => $jumatMinutes,
            'active_mode' => $activeMode,
            'effective_mode' => $effectiveMode,
        ]);
    }
}
