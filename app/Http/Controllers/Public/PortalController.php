<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\FinanceAccount;
use App\Models\FinanceTransaction;
use App\Models\Mosque;
use App\Models\PrayerSchedule;
use App\Models\ServiceSchedule;
use App\Services\PrayerTimeService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    private function resolvePublicMosque(Request $request): ?Mosque
    {
        $slug = $request->query('masjid');

        if (is_string($slug) && $slug !== '') {
            $bySlug = Mosque::query()->where('slug', $slug)->where('is_active', true)->first();
            if ($bySlug) {
                return $bySlug;
            }
        }

        return Mosque::query()->where('is_active', true)->first();
    }

    private function formatPrayerTimesCard(?Mosque $mosque): ?array
    {
        if (! $mosque) {
            return null;
        }

        $times = app(PrayerTimeService::class)->getTodayPrayerTimes(
            (string) ($mosque->city_id ?: PrayerTimeService::DEFAULT_CITY_ID)
        );

        return [
            'subuh' => $times['subuh'] ?? '-',
            'terbit' => $times['terbit'] ?? ($times['syuruq'] ?? '-'),
            'dhuha' => $times['dhuha'] ?? '-',
            'dzuhur' => $times['dzuhur'] ?? '-',
            'ashar' => $times['ashar'] ?? '-',
            'maghrib' => $times['maghrib'] ?? '-',
            'isya' => $times['isya'] ?? '-',
        ];
    }

    public function home(Request $request): Response
    {
        $mosque = $this->resolvePublicMosque($request);

        if (! $mosque) {
            return Inertia::render('Public/Home', [
                'mosque' => null,
                'todayPrayerTimes' => null,
                'upcomingEvents' => [],
                'latestAnnouncements' => [],
                'financeSummary' => [
                    'income_total' => 0,
                    'expense_total' => 0,
                    'balance' => 0,
                ],
                'settings' => [
                    'show_public_report' => false,
                    'show_donation_page' => false,
                    'show_events' => false,
                    'show_announcements' => false,
                    'show_prayer_schedule' => false,
                    'show_contact' => true,
                ],
            ]);
        }

        $settings = [
            'show_public_report' => $mosque->settings['show_public_report'] ?? false,
            'show_donation_page' => $mosque->settings['show_donation_page'] ?? true,
            'show_events' => $mosque->settings['show_events'] ?? true,
            'show_announcements' => $mosque->settings['show_announcements'] ?? true,
            'show_prayer_schedule' => $mosque->settings['show_prayer_schedule'] ?? true,
            'show_contact' => $mosque->settings['show_contact'] ?? true,
        ];

        $upcomingEvents = Event::query()
            ->where('mosque_id', $mosque->id)
            ->where('start_at', '>=', now())
            ->where('start_at', '<=', now()->addDays(14))
            ->where('status', 'published')
            ->orderBy('start_at')
            ->take(5)
            ->get(['id', 'title', 'start_at', 'location'])
            ->map(fn (Event $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'start_at' => optional($event->start_at)->format('Y-m-d H:i:s'),
                'location' => $event->location,
            ])
            ->values()
            ->all();

        $latestAnnouncements = Announcement::query()
            ->where('mosque_id', $mosque->id)
            ->where('status', 'published')
            ->latest('published_at')
            ->take(5)
            ->get(['id', 'title', 'content', 'published_at'])
            ->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'excerpt' => str((string) $announcement->content)->limit(140)->value(),
                'published_at' => optional($announcement->published_at)->format('d M Y'),
            ])
            ->values()
            ->all();

        $incomeTotal = (float) FinanceTransaction::query()
            ->where('mosque_id', $mosque->id)
            ->where('entry_type', 'income')
            ->where('status', 'approved')
            ->sum('amount');

        $expenseTotal = (float) FinanceTransaction::query()
            ->where('mosque_id', $mosque->id)
            ->where('entry_type', 'expense')
            ->where('status', 'approved')
            ->sum('amount');

        $openingBalance = (float) FinanceAccount::query()
            ->where('mosque_id', $mosque->id)
            ->where('is_active', true)
            ->sum('opening_balance');

        $financeSummary = [
            'income_total' => $incomeTotal,
            'expense_total' => $expenseTotal,
            'balance' => $openingBalance + $incomeTotal - $expenseTotal,
        ];

        return Inertia::render('Public/Home', [
            'mosque' => $mosque,
            'todayPrayerTimes' => $settings['show_prayer_schedule'] ? $this->formatPrayerTimesCard($mosque) : null,
            'upcomingEvents' => $upcomingEvents,
            'latestAnnouncements' => $latestAnnouncements,
            'financeSummary' => $financeSummary,
            'settings' => $settings,
        ]);
    }

    public function profile(Request $request): Response
    {
        $mosque = $this->resolvePublicMosque($request);

        return Inertia::render('Public/Profile', [
            'mosque' => $mosque,
        ]);
    }

    public function schedule(Request $request): Response
    {
        $mosque = $this->resolvePublicMosque($request);

        $prayerSchedules = $mosque
            ? PrayerSchedule::query()
                ->where('mosque_id', $mosque->id)
                ->where('status', 'published')
                ->whereDate('schedule_date', '>=', now()->toDateString())
                ->orderBy('schedule_date')
                ->take(14)
                ->get()
                ->map(fn (PrayerSchedule $item): array => [
                    'id' => $item->id,
                    'prayer_name' => $item->prayer_name,
                    'schedule_date' => optional($item->schedule_date)->format('d M Y'),
                    'prayer_time' => $item->prayer_time,
                    'imam_name' => $item->imam_name,
                    'muadzin_name' => $item->muadzin_name,
                    'khatib_name' => $item->khatib_name,
                ])
                ->values()
                ->all()
            : [];

        $serviceSchedules = $mosque
            ? ServiceSchedule::query()
                ->where('mosque_id', $mosque->id)
                ->where('status', 'published')
                ->where('scheduled_at', '>=', now())
                ->orderBy('scheduled_at')
                ->take(14)
                ->get()
                ->map(fn (ServiceSchedule $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'role_type' => $item->role_type,
                    'person_name' => $item->person_name,
                    'location' => $item->location,
                    'scheduled_at' => optional($item->scheduled_at)->format('d M Y H:i'),
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('Public/Schedule', [
            'mosque' => $mosque,
            'todayPrayerTimes' => $this->formatPrayerTimesCard($mosque),
            'prayerSchedules' => $prayerSchedules,
            'serviceSchedules' => $serviceSchedules,
        ]);
    }

    public function events(Request $request): Response
    {
        $mosque = $this->resolvePublicMosque($request);

        $events = Event::query()
            ->where('mosque_id', $mosque->id ?? 0)
            ->where('status', 'published')
            ->where('start_at', '>=', now())
            ->orderBy('start_at')
            ->paginate(12)
            ->through(fn (Event $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'start_at' => optional($event->start_at)->format('d M Y H:i'),
                'end_at' => optional($event->end_at)->format('d M Y H:i'),
                'location' => $event->location,
                'pic_name' => $event->pic_name,
                'notes' => $event->notes,
            ]);

        return Inertia::render('Public/Events', [
            'mosque' => $mosque,
            'events' => $events,
        ]);
    }

    public function announcements(Request $request): Response
    {
        $mosque = $this->resolvePublicMosque($request);

        $announcements = Announcement::query()
            ->where('mosque_id', $mosque->id ?? 0)
            ->where('status', 'published')
            ->latest('published_at')
            ->paginate(12)
            ->through(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'content' => $announcement->content,
                'excerpt' => str((string) $announcement->content)->limit(160)->value(),
                'published_at' => optional($announcement->published_at)->format('d M Y'),
            ]);

        return Inertia::render('Public/Announcements', [
            'mosque' => $mosque,
            'announcements' => $announcements,
        ]);
    }

    public function donation(Request $request): Response
    {
        $mosque = $this->resolvePublicMosque($request);
        $rawSettings = is_array($mosque?->settings) ? $mosque->settings : [];

        $bankAccounts = [];
        if (! empty($rawSettings['donation_bank_name']) && ! empty($rawSettings['donation_account_number'])) {
            $bankAccounts[] = [
                'bank_name' => $rawSettings['donation_bank_name'],
                'account_number' => $rawSettings['donation_account_number'],
                'account_holder' => $rawSettings['donation_account_holder'] ?: ($mosque?->name ?? 'DKM Masjid'),
            ];
        }

        if (empty($bankAccounts) && $mosque) {
            $bankAccounts = FinanceAccount::query()
                ->where('mosque_id', $mosque->id)
                ->where('is_active', true)
                ->where('account_type', 'bank')
                ->orderBy('name')
                ->get()
                ->map(fn (FinanceAccount $account): array => [
                    'bank_name' => $account->name,
                    'account_number' => $account->code ?: '-',
                    'account_holder' => $mosque->name,
                    'description' => $account->description,
                ])
                ->values()
                ->all();
        }

        $qrisInfo = ! empty($rawSettings['donation_qris_url'])
            ? ['image_url' => $rawSettings['donation_qris_url']]
            : null;

        return Inertia::render('Public/Donation', [
            'mosque' => $mosque,
            'settings' => [
                'bank_accounts' => $bankAccounts,
                'qris_info' => $qrisInfo,
            ],
        ]);
    }

    public function financeReport(Request $request): Response
    {
        $mosque = $this->resolvePublicMosque($request);
        $settings = is_array($mosque?->settings) ? $mosque->settings : [];

        if (! ($settings['show_public_report'] ?? false)) {
            return Inertia::render('Public/FinanceReport', [
                'mosque' => $mosque,
                'financeData' => null,
                'error' => 'Laporan keuangan publik belum diaktifkan.',
            ]);
        }

        $accounts = FinanceAccount::query()
            ->where('mosque_id', $mosque->id ?? 0)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'account_type', 'opening_balance']);

        $allApproved = FinanceTransaction::query()
            ->where('mosque_id', $mosque->id ?? 0)
            ->where('status', 'approved')
            ->get(['finance_account_id', 'entry_type', 'amount']);

        $openingBalance = (float) $accounts->sum('opening_balance');
        $allIncome = (float) $allApproved->where('entry_type', 'income')->sum('amount');
        $allExpense = (float) $allApproved->where('entry_type', 'expense')->sum('amount');
        $totalBalance = $openingBalance + $allIncome - $allExpense;

        $accountBalances = $accounts->map(function (FinanceAccount $acc) use ($allApproved): array {
            $accTx = $allApproved->where('finance_account_id', $acc->id);
            $accIn = (float) $accTx->where('entry_type', 'income')->sum('amount');
            $accOut = (float) $accTx->where('entry_type', 'expense')->sum('amount');
            return [
                'name' => $acc->name,
                'account_type' => $acc->account_type ?: 'cash',
                'balance' => (float) ($acc->opening_balance + $accIn - $accOut),
            ];
        })->values()->all();

        $transactions = FinanceTransaction::query()
            ->with('category:id,name')
            ->where('mosque_id', $mosque->id ?? 0)
            ->where('status', 'approved')
            ->where('transaction_date', '>=', now()->subYear())
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get(['id', 'title', 'transaction_date', 'entry_type', 'amount', 'finance_category_id']);

        $monthlyIncome = $transactions->where('entry_type', 'income')
            ->groupBy(fn ($t) => $t->transaction_date->format('Ym'))
            ->map(fn ($group) => $group->sum('amount'))
            ->map(fn ($sum, $key) => [
                'year' => (int) substr($key, 0, 4),
                'month' => (int) substr($key, 4, 2),
                'income' => (float) $sum,
            ]);

        $monthlyExpense = $transactions->where('entry_type', 'expense')
            ->groupBy(fn ($t) => $t->transaction_date->format('Ym'))
            ->map(fn ($group) => $group->sum('amount'))
            ->map(fn ($sum, $key) => [
                'year' => (int) substr($key, 0, 4),
                'month' => (int) substr($key, 4, 2),
                'expense' => (float) $sum,
            ]);

        $monthly = collect();
        $allMonths = $monthlyIncome->keys()->merge($monthlyExpense->keys())->unique()->sort();
        foreach ($allMonths as $month) {
            $monthly->push([
                'year' => (int) substr($month, 0, 4),
                'month' => (int) substr($month, 4, 2),
                'income' => (float) ($monthlyIncome[$month]['income'] ?? 0),
                'expense' => (float) ($monthlyExpense[$month]['expense'] ?? 0),
            ]);
        }

        $incomeSum = (float) $transactions->where('entry_type', 'income')->sum('amount');
        $expenseSum = (float) $transactions->where('entry_type', 'expense')->sum('amount');

        $incomeByCategory = $transactions->where('entry_type', 'income')
            ->groupBy(fn ($t) => $t->category?->name ?? 'Pemasukan Lainnya')
            ->map(function ($group, $name) use ($incomeSum): array {
                $total = (float) $group->sum('amount');
                $count = (int) $group->count();
                return [
                    'category' => (string) $name,
                    'total' => $total,
                    'count' => $count,
                    'avg' => $count > 0 ? (float) round($total / $count) : 0.0,
                    'percentage' => $incomeSum > 0 ? (int) round(($total / $incomeSum) * 100) : 0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $expenseByCategory = $transactions->where('entry_type', 'expense')
            ->groupBy(fn ($t) => $t->category?->name ?? 'Operasional Lainnya')
            ->map(function ($group, $name) use ($expenseSum): array {
                $total = (float) $group->sum('amount');
                $count = (int) $group->count();
                return [
                    'category' => (string) $name,
                    'total' => $total,
                    'count' => $count,
                    'avg' => $count > 0 ? (float) round($total / $count) : 0.0,
                    'percentage' => $expenseSum > 0 ? (int) round(($total / $expenseSum) * 100) : 0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $recentExpenses = $transactions->where('entry_type', 'expense')
            ->take(8)
            ->map(fn ($t): array => [
                'id' => $t->id,
                'title' => (string) $t->title,
                'category' => (string) ($t->category?->name ?? 'Operasional Lainnya'),
                'amount' => (float) $t->amount,
                'date' => optional($t->transaction_date)->locale('id')->translatedFormat('d M Y') ?? '-',
            ])
            ->values()
            ->all();

        $absorptionPct = $incomeSum > 0 ? (int) min(999, round(($expenseSum / $incomeSum) * 100)) : 0;

        $financeData = [
            'monthly' => $monthly->values()->all(),
            'totals' => [
                'income' => $incomeSum,
                'expense' => $expenseSum,
                'balance' => $totalBalance,
                'net_period' => $incomeSum - $expenseSum,
                'tx_count' => (int) $transactions->count(),
                'income_tx_count' => (int) $transactions->where('entry_type', 'income')->count(),
                'expense_tx_count' => (int) $transactions->where('entry_type', 'expense')->count(),
                'absorption_pct' => $absorptionPct,
            ],
            'accounts' => $accountBalances,
            'income_by_category' => $incomeByCategory,
            'expense_by_category' => $expenseByCategory,
            'recent_expenses' => $recentExpenses,
        ];

        return Inertia::render('Public/FinanceReport', [
            'mosque' => $mosque,
            'financeData' => $financeData,
        ]);
    }

    public function contact(Request $request): Response
    {
        $mosque = $this->resolvePublicMosque($request);
        $settings = is_array($mosque?->settings) ? $mosque->settings : [];

        return Inertia::render('Public/Contact', [
            'mosque' => $mosque,
            'show_contact' => $settings['show_contact'] ?? true,
        ]);
    }
}