<?php

namespace Tests\Feature;

use App\Models\Mosque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicPrayerTimesTest extends TestCase
{
    use RefreshDatabase;

    public function test_jadwal_shalat_renders_blade_view_with_existing_props(): void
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
                            'terbit' => '05:30',
                            'dhuha' => '06:10',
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
            ->assertViewIs('public.prayer-times.index')
            ->assertViewHas('mosque', fn ($m) => $m->id === $mosque->id && $m->name === 'Masjid Uji')
            ->assertViewHas('prayerTimes')
            ->assertViewHas('todayPrayerTimes', fn ($t) => $t['maghrib'] === '17:55')
            ->assertViewHas('media')
            ->assertViewHas('financeSummary')
            ->assertViewHas('upcomingEvents');
    }

    public function test_jadwal_shalat_renders_gracefully_without_active_mosque(): void
    {
        Mosque::query()->update(['is_active' => false]);
        Http::fake();

        $response = $this->get('/jadwal-shalat');

        $response->assertOk()
            ->assertViewIs('public.prayer-times.index')
            ->assertViewHas('error', 'Mosque not configured')
            ->assertViewHas('mosque', null)
            ->assertViewHas('prayerTimes', null)
            ->assertViewHas('todayPrayerTimes', null);
    }

    public function test_jadwal_shalat_api_endpoint_is_unchanged(): void
    {
        $this->getJson('/api/prayer-times/today')
            ->assertOk()
            ->assertJsonPath('status', 'success');
    }
}
