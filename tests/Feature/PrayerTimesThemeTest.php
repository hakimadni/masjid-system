<?php

namespace Tests\Feature;

use App\Services\PrayerTimeService;
use Tests\TestCase;

class PrayerTimesThemeTest extends TestCase
{
    /**
     * Test /api/prayer-times/today endpoint returns expected JSON format
     */
    public function test_prayer_times_today_api_returns_success_and_valid_structure(): void
    {
        $response = $this->getJson('/api/prayer-times/today');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'imsak',
                    'subuh',
                    'terbit',
                    'syuruq',
                    'dzuhur',
                    'ashar',
                    'maghrib',
                    'isya',
                    'date',
                ],
                'info' => [
                    'is_night',
                    'current_time',
                    'maghrib',
                    'terbit',
                    'syuruq',
                    'status_text',
                ],
                'timezone',
                'server_time',
            ])
            ->assertJson([
                'status' => 'success',
                'timezone' => 'Asia/Jakarta',
            ]);

        $data = $response->json('data');
        $this->assertNotEmpty($data['maghrib']);
        $this->assertNotEmpty($data['terbit']);
        $this->assertEquals($data['terbit'], $data['syuruq']);
    }

    /**
     * Test night mode logic calculation for Maghrib to Syuruq range
     */
    public function test_night_mode_calculation_across_different_hours(): void
    {
        $service = app(PrayerTimeService::class);
        $samplePrayer = [
            'maghrib' => '17:49',
            'terbit' => '05:28',
            'syuruq' => '05:28',
        ];

        // Night time cases (Maghrib until 23:59, and 00:00 until Syuruq)
        $this->assertTrue($service->isNightMode($samplePrayer, '17:49'), 'Maghrib exact time should be night mode');
        $this->assertTrue($service->isNightMode($samplePrayer, '18:30'), 'After Maghrib should be night mode');
        $this->assertTrue($service->isNightMode($samplePrayer, '23:59'), 'Late night before midnight should be night mode');
        $this->assertTrue($service->isNightMode($samplePrayer, '00:00'), 'Midnight should be night mode');
        $this->assertTrue($service->isNightMode($samplePrayer, '04:15'), 'Subuh time before syuruq should be night mode');
        $this->assertTrue($service->isNightMode($samplePrayer, '05:27'), 'One minute before syuruq should be night mode');

        // Day time cases (Syuruq until before Maghrib)
        $this->assertFalse($service->isNightMode($samplePrayer, '05:28'), 'Syuruq exact time should be day mode (light)');
        $this->assertFalse($service->isNightMode($samplePrayer, '06:00'), 'Morning after syuruq should be day mode (light)');
        $this->assertFalse($service->isNightMode($samplePrayer, '12:00'), 'Midday should be day mode (light)');
        $this->assertFalse($service->isNightMode($samplePrayer, '15:30'), 'Ashar time should be day mode (light)');
        $this->assertFalse($service->isNightMode($samplePrayer, '17:48'), 'One minute before Maghrib should be day mode (light)');
    }

    /**
     * Test Inertia shares prayer_times prop globally
     */
    public function test_inertia_shares_prayer_times_prop(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $page = $response->viewData('page');

        $this->assertArrayHasKey('props', $page);
        $this->assertArrayHasKey('prayer_times', $page['props']);

        $prayerTimes = $page['props']['prayer_times'];
        $this->assertEquals('Asia/Jakarta', $prayerTimes['timezone']);
        $this->assertArrayHasKey('maghrib', $prayerTimes);
        $this->assertArrayHasKey('terbit', $prayerTimes);
        $this->assertArrayHasKey('syuruq', $prayerTimes);
        $this->assertArrayHasKey('is_night', $prayerTimes);
        $this->assertIsBool($prayerTimes['is_night']);
    }

    /**
     * Test root blade view contains anti-FOUC script with Asia/Jakarta schedule
     */
    public function test_app_blade_view_contains_anti_fouc_script(): void
    {
        $html = view('app', [
            'page' => [
                'component' => 'Welcome',
                'props' => [],
                'url' => '/',
                'version' => '',
            ],
        ])->render();

        $this->assertStringContainsString('Anti-FOUC Dark Mode Init Script', $html);
        $this->assertStringContainsString('masjidos_theme', $html);
        $this->assertStringContainsString('Asia/Jakarta', $html);
        $this->assertStringContainsString("classList.add('dark')", $html);
    }
}
