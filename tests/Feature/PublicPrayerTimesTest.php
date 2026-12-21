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
            ->assertViewIs('public.tv.index')
            ->assertViewHas('mosque', fn ($m) => $m->id === $mosque->id && $m->name === 'Masjid Uji')
            ->assertViewHas('prayerTimes')
            ->assertSee('id="tvCanvas"', false)
            ->assertSee('card-prayer', false)
            ->assertSee('floating-card', false)
            ->assertSee('images/tv/Fajr.png', false)
            ->assertSee('images/tv/Dhuhr.png', false)
            ->assertSee('images/tv/Asr.png', false)
            ->assertSee('images/tv/Maghrib.png', false)
            ->assertSee('images/tv/Isya.png', false)
            ->assertSee('images/tv/Shurq.png', false)
            ->assertDontSee('Jadwal Sholat Bulan Ini')
            ->assertDontSee('data-page');
    }

    public function test_jadwal_shalat_supports_display_modes_and_falls_back_for_unknown_modes(): void
    {
        Mosque::query()->update(['is_active' => false]);
        Mosque::create([
            'name' => 'Masjid Mode',
            'slug' => 'masjid-mode',
            'city_id' => '1301',
            'is_active' => true,
        ]);

        Http::fake(['api.myquran.com/*' => Http::response([
            'status' => true,
            'data' => ['jadwal' => [now()->format('Y-m-d') => [
                            'imsak' => '04:10', 'subuh' => '04:20', 'terbit' => '05:30', 'dhuha' => '06:10',
                            'dzuhur' => '12:00', 'ashar' => '15:10', 'maghrib' => '18:00', 'isya' => '19:10',
                        ]]],
        ])]);

        $this->get('/jadwal-shalat?mode=jumat')
            ->assertOk()
            ->assertViewIs('public.tv.index')
            ->assertSee('Khatib', false);

        $this->get('/jadwal-shalat?mode=tidak-valid')
            ->assertOk()
            ->assertViewIs('public.tv.index')
            ->assertSee('id="tvCanvas"', false);
    }

    public function test_jadwal_shalat_renders_gracefully_without_active_mosque(): void
    {
        Mosque::query()->update(['is_active' => false]);
        Http::fake();

        $response = $this->get('/jadwal-shalat');

        $response->assertOk()
            ->assertViewIs('public.tv.index')
            ->assertSee('Masjid Utama')
            ->assertSee('id="tvCanvas"', false);
    }

    public function test_jadwal_shalat_api_endpoint_is_unchanged(): void
    {
        $this->getJson('/api/prayer-times/today')
            ->assertOk()
            ->assertJsonPath('status', 'success');
    }
}
