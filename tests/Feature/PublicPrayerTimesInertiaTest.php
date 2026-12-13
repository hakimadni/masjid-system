<?php

namespace Tests\Feature;

use App\Models\Mosque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicPrayerTimesInertiaTest extends TestCase
{
    use RefreshDatabase;

    public function test_jadwal_shalat_renders_inertia_page_with_existing_props(): void
    {
        Mosque::query()->update(['is_active' => false]);

        $mosque = Mosque::create([
            'name' => 'Masjid Uji',
            'slug' => 'masjid-uji',
            'city_id' => '1301',
            'is_active' => true,
        ]);

        $today = now()->format('Y-m-d');
        Http::fake([
            'api.myquran.com/*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => '1301',
                    'jadwal' => [
                        $today => [
                            'imsak' => '04:10',
                            'subuh' => '04:20',
                            'dzuhur' => '11:50',
                            'ashar' => '15:10',
                            'maghrib' => '17:55',
                            'isya' => '19:05',
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->get('/jadwal-shalat');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/PrayerTimes')
                ->has('mosque', fn ($m) => $m->where('id', $mosque->id)->where('name', 'Masjid Uji')->etc())
                ->has('prayerTimes.jadwal')
                ->where('todayPrayerTimes.maghrib', '17:55')
                ->has('media')
                ->has('financeSummary')
                ->has('upcomingEvents')
                ->missing('error')
            );
    }

    public function test_jadwal_shalat_renders_gracefully_without_active_mosque(): void
    {
        Mosque::query()->update(['is_active' => false]);
        Http::fake();

        $response = $this->get('/jadwal-shalat');

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/PrayerTimes')
                ->where('error', 'Mosque not configured')
                ->where('mosque', null)
                ->where('prayerTimes', null)
                ->where('todayPrayerTimes', null)
                ->where('media', [])
                ->where('financeSummary', [])
                ->where('upcomingEvents', [])
            );
    }

    public function test_jadwal_shalat_api_endpoint_is_unchanged(): void
    {
        $this->getJson('/api/prayer-times/today')
            ->assertOk()
            ->assertJsonPath('status', 'success');
    }
}
