<?php

namespace App\Http\Middleware;

use App\Services\PrayerTimeService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing(['roles.permissions:id,slug', 'roles:id,slug', 'mosque:id,name,slug,city_id']);
        }

        $prayerTimeService = app(PrayerTimeService::class);
        $cityId = $user?->mosque?->city_id ?: PrayerTimeService::DEFAULT_CITY_ID;
        $todayTimes = $prayerTimeService->getTodayPrayerTimes((string) $cityId);
        $prayerInfo = $prayerTimeService->getPrayerWindowInfo($todayTimes);

        return [
            ...parent::share($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'danger' => fn () => $request->session()->get('danger'),
                'status' => fn () => $request->session()->get('status'),
            ],
            'auth' => [
                'user' => $user,
                'role_slugs' => $user?->roles->pluck('slug')->values()->all() ?? [],
                'permission_slugs' => $user?->permissions()->all() ?? [],
                'active_mosque' => $user?->mosque?->only(['id', 'name', 'slug']),
            ],
            'prayer_times' => [
                'today' => $todayTimes,
                'info' => $prayerInfo,
                'maghrib' => $todayTimes['maghrib'] ?? '17:55',
                'terbit' => $todayTimes['terbit'] ?? ($todayTimes['syuruq'] ?? '05:40'),
                'syuruq' => $todayTimes['syuruq'] ?? ($todayTimes['terbit'] ?? '05:40'),
                'is_night' => $prayerInfo['is_night'],
                'timezone' => PrayerTimeService::TIMEZONE,
            ],
            'navigation' => [
                'primary' => [
                    'dashboard',
                    'finance.index',
                    'donations.index',
                    'schedules.index',
                    'events.index',
                    'jamaahs.index',
                    'assets.index',
                    'documents.index',
                    'announcements.index',
                    'reports.index',
                    'settings.index',
                ],
                'qurban' => [
                    'qurban.dashboard',
                    'savings.index',
                    'animals.index',
                    'participants.index',
                    'slaughterings.index',
                    'volunteers.index',
                    'distributions.index',
                ],
            ],
        ];
    }
}
