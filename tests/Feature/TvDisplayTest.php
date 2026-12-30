<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\FinanceTransaction;
use App\Models\Mosque;
use App\Models\PrayerSchedule;
use App\Services\PrayerTimeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TvDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'api.myquran.com/*' => Http::response([
                'status' => true,
                'data' => [
                    'lokasi' => 'KOTA JAKARTA',
                    'jadwal' => [
                        'imsak' => '04:15',
                        'subuh' => '04:25',
                        'terbit' => '05:35',
                        'dhuha' => '06:00',
                        'dzuhur' => '11:50',
                        'ashar' => '15:05',
                        'maghrib' => '17:52',
                        'isya' => '19:02',
                        'date' => now()->format('Y-m-d'),
                    ],
                ],
            ], 200),
            'api.aladhan.com/*' => Http::response([], 404),
        ]);
    }

    public function test_tv_display_route_returns_200_and_prayer_names(): void
    {
        Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-uji-coba'],
            [
                'name' => 'Masjid Uji Coba',
                'city_id' => '1301',
                'is_active' => true,
            ]
        );

        $response = $this->get('/jadwal-shalat?mosque=masjid-uji-coba');

        $response->assertStatus(200);
        $response->assertViewIs('public.tv.index');
        $response->assertSee('Masjid Uji Coba');
        $response->assertSee('Subuh');
        $response->assertSee('Syuruq');
        $response->assertSee('Dzuhur');
        $response->assertSee('Ashar');
        $response->assertSee('Maghrib');
        $response->assertSee('Isya');
        $response->assertSee('04:25');
        $response->assertSee('11:50');
    }

    public function test_tv_data_json_endpoint_returns_valid_structure(): void
    {
        Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-uji-coba'],
            [
                'name' => 'Masjid Uji Coba',
                'city_id' => '1301',
                'is_active' => true,
            ]
        );

        $response = $this->getJson('/jadwal-shalat/data?mosque=masjid-uji-coba');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'mosque' => [
                    'name',
                    'slug',
                ],
                'prayer_times' => [
                    'subuh',
                    'dzuhur',
                    'ashar',
                    'maghrib',
                    'isya',
                ],
                'info',
                'server_time',
                'timezone',
                'events',
                'finance_summary',
                'officers',
            ])
            ->assertJson([
                'status' => 'success',
                'timezone' => 'Asia/Jakarta',
            ]);
    }

    public function test_tv_display_works_with_no_media_and_no_announcements(): void
    {
        Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-tanpa-media'],
            [
                'name' => 'Masjid Tanpa Media',
                'city_id' => '1301',
                'is_active' => true,
            ]
        );

        $response = $this->get('/jadwal-shalat?mosque=masjid-tanpa-media');

        $response->assertStatus(200);
        $response->assertSee('Masjid Tanpa Media');
        $response->assertSee('Ahlan wa sahlan');
    }

    public function test_tv_display_contains_tv_settings_json(): void
    {
        Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-settings'],
            [
                'name' => 'Masjid Settings',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'adzan_seconds' => 120,
                        'sholat_minutes' => 8,
                    ]
                ]
            ]
        );

        $response = $this->get('/jadwal-shalat?mosque=masjid-settings');
        $response->assertStatus(200);
        $response->assertSee('120');
        $response->assertSee('8');
    }

    public function test_info_slides_appear_when_data_exists_and_absent_when_empty_or_toggled_off(): void
    {
        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-info-test'],
            [
                'name' => 'Masjid Info Test',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'info_slides' => [
                            'events' => true,
                            'finance' => true,
                            'officers' => true,
                        ]
                    ]
                ]
            ]
        );

        // Initially no events, finance, or officers -> info slides should not appear
        $response = $this->get('/jadwal-shalat?mosque=masjid-info-test');
        $response->assertStatus(200);
        $response->assertDontSee('Kajian & Acara Terdekat', false);
        $response->assertDontSee('Ringkasan Kas 30 Hari', false);
        $response->assertDontSee('Petugas Shalat Hari Ini', false);

        // Add Event, Finance Transaction, Prayer Schedule
        Event::create([
            'mosque_id' => $mosque->id,
            'title' => 'Kajian Akbar Subuh',
            'start_at' => now()->addDays(1),
            'status' => 'published',
        ]);

        FinanceTransaction::create([
            'mosque_id' => $mosque->id,
            'entry_type' => 'income',
            'amount' => 500000,
            'transaction_date' => now(),
            'status' => 'approved',
            'title' => 'Infaq Jumat',
        ]);

        PrayerSchedule::create([
            'mosque_id' => $mosque->id,
            'schedule_date' => today(),
            'prayer_name' => 'Subuh',
            'prayer_time' => '04:25',
            'imam_name' => 'Ustadz Ahmad',
            'status' => 'published',
        ]);

        // Now they should appear
        $response2 = $this->get('/jadwal-shalat?mosque=masjid-info-test');
        $response2->assertStatus(200);
        $response2->assertSee('Kajian & Acara Terdekat', false);
        $response2->assertSee('Kajian Akbar Subuh', false);
        $response2->assertSee('Ringkasan Kas 30 Hari', false);
        $response2->assertSee('Petugas Shalat Hari Ini', false);
        $response2->assertSee('Ustadz Ahmad', false);

        // Toggle them off in settings
        $mosque->update([
            'settings' => [
                'tv' => [
                    'info_slides' => [
                        'events' => false,
                        'finance' => false,
                        'officers' => false,
                    ]
                ]
            ]
        ]);

        $response3 = $this->get('/jadwal-shalat?mosque=masjid-info-test');
        $response3->assertStatus(200);
        $response3->assertDontSee('Kajian & Acara Terdekat', false);
        $response3->assertDontSee('Ringkasan Kas 30 Hari', false);
        $response3->assertDontSee('Petugas Shalat Hari Ini', false);
    }

    public function test_friday_mode_renders_jumat_and_khatib_when_friday(): void
    {
        \Carbon\Carbon::setTestNow('2026-06-05 10:00:00'); // June 5, 2026 is a Friday

        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-jumat'],
            [
                'name' => 'Masjid Jumat',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'jumat_mode' => true,
                        'info_slides' => ['officers' => true],
                    ]
                ]
            ]
        );

        PrayerSchedule::create([
            'mosque_id' => $mosque->id,
            'schedule_date' => today(),
            'prayer_name' => 'Dzuhur',
            'prayer_time' => '11:50',
            'imam_name' => 'Ustadz Ali',
            'khatib_name' => 'Ustadz Hasan',
            'status' => 'published',
        ]);

        $response = $this->get('/jadwal-shalat?mosque=masjid-jumat');
        $response->assertStatus(200);
        $response->assertSee('Jumat');
        $response->assertSee('Ustadz Hasan');

        $responseJson = $this->getJson('/jadwal-shalat/data?mosque=masjid-jumat');
        $responseJson->assertStatus(200);
        $responseJson->assertJsonPath('is_friday_mode', true);

        \Carbon\Carbon::setTestNow();
    }

    public function test_friday_mode_off_renders_dzuhur(): void
    {
        \Carbon\Carbon::setTestNow('2026-06-05 10:00:00'); // Friday

        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-jumat-off'],
            [
                'name' => 'Masjid Jumat Off',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'jumat_mode' => false,
                    ]
                ]
            ]
        );

        $response = $this->get('/jadwal-shalat?mosque=masjid-jumat-off');
        $response->assertStatus(200);
        $response->assertSee('Dzuhur');

        \Carbon\Carbon::setTestNow();
    }

    public function test_sound_settings_appear_only_when_enabled(): void
    {
        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-sound'],
            [
                'name' => 'Masjid Sound',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'sound_enabled' => true,
                        'prebeep_seconds' => 120,
                        'beep_volume' => 0.8,
                    ]
                ]
            ]
        );

        $response = $this->get('/jadwal-shalat?mosque=masjid-sound');
        $response->assertStatus(200);
        $response->assertSee('unmuteHint');
    }

    public function test_tv_preview_modes_return_200(): void
    {
        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-preview'],
            [
                'name' => 'Masjid Preview',
                'city_id' => '1301',
                'is_active' => true,
            ]
        );

        $this->get('/jadwal-shalat?mosque=masjid-preview&preview=jumat')->assertStatus(200)->assertSee('Jumat');
        $this->get('/jadwal-shalat?mosque=masjid-preview&preview=media')->assertStatus(200);
        $this->get('/jadwal-shalat?mosque=masjid-preview&preview=laporan')->assertStatus(200)->assertSee('Ringkasan Kas');
        $this->get('/jadwal-shalat?mosque=masjid-preview&preview=kajian')->assertStatus(200)->assertSee('Kajian');
    }

    public function test_tv_display_is_pure_blade_without_inertia_or_vite(): void
    {
        $response = $this->get('/jadwal-shalat');
        $response->assertStatus(200);
        $response->assertDontSee('data-page');
        $response->assertDontSee('@vite');
        $response->assertViewIs('public.tv.index');
    }

    public function test_tv_display_simulation_times(): void
    {
        foreach (['04:25', '04:28', '04:35', '12:00', '19:02'] as $time) {
            $response = $this->get("/jadwal-shalat?simulate={$time}");
            $response->assertStatus(200);
        }
    }

    public function test_sound_disabled_does_not_show_unmute_hint(): void
    {
        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-sound-off'],
            [
                'name' => 'Masjid Sound Off',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'sound_enabled' => false,
                    ]
                ]
            ]
        );

        $response = $this->get('/jadwal-shalat?mosque=masjid-sound-off');
        $response->assertStatus(200);
        $response->assertDontSee('id="unmuteHint"');
    }

    public function test_tv_redirects_permanently_to_jadwal_shalat(): void
    {
        $response = $this->get('/tv?mosque=masjid-uji-coba&simulate=12:00');
        $response->assertStatus(301);
        $response->assertRedirect('/jadwal-shalat?mosque=masjid-uji-coba&simulate=12%3A00');

        $responseData = $this->get('/tv/data?mosque=masjid-uji-coba');
        $responseData->assertStatus(301);
        $responseData->assertRedirect('/jadwal-shalat/data?mosque=masjid-uji-coba');
    }

    public function test_tv_display_exposes_active_mode_and_falls_back_for_invalid_mode(): void
    {
        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-mode-test'],
            [
                'name' => 'Masjid Mode Test',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'display_mode' => 'kajian',
                    ]
                ]
            ]
        );

        $response = $this->getJson('/jadwal-shalat/data?mosque=masjid-mode-test');
        $response->assertStatus(200)
            ->assertJsonPath('active_mode', 'kajian');

        $mosque->update([
            'settings' => [
                'tv' => [
                    'display_mode' => 'invalid-mode',
                ]
            ]
        ]);

        $response2 = $this->getJson('/jadwal-shalat/data?mosque=masjid-mode-test');
        $response2->assertStatus(200)
            ->assertJsonPath('active_mode', 'normal');
    }

    public function test_tv_data_and_laporan_mode_include_enriched_finance_stats(): void
    {
        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-stats-test'],
            [
                'name' => 'Masjid Stats',
                'city_id' => '1301',
                'is_active' => true,
            ]
        );

        $response = $this->getJson('/jadwal-shalat/data?mosque=masjid-stats-test&preview=laporan');
        $response->assertOk()
            ->assertJsonStructure([
                'finance_summary' => [
                    'balance',
                    'income',
                    'expense',
                    'net',
                    'income_ratio_pct',
                    'expense_ratio_pct',
                    'weekly_bars',
                ],
                'spotlight' => [
                    'kajian' => ['title', 'speaker_name', 'speaker_role', 'schedule_text'],
                    'jumat' => ['title', 'khatib_name', 'imam_name', 'muadzin_name'],
                ],
            ]);

        $this->assertCount(4, $response->json('finance_summary.weekly_bars'));

        $viewRes = $this->get('/jadwal-shalat?mosque=masjid-stats-test&preview=laporan');
        $viewRes->assertOk()
            ->assertSee('SALDO KAS MASJID SAAT INI')
            ->assertSee('Pengeluaran per Kategori')
            ->assertSee('Pemasukan per Kategori')
            ->assertSee('Proporsi Kas');
    }

    public function test_tv_kajian_and_jumat_modes_render_spotlight_layout_and_photo_slots(): void
    {
        Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-spotlight-test'],
            [
                'name' => 'Masjid Spotlight',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'kajian_spotlight' => [
                            'title' => 'Pengajian Subuh Kitab Fathul Majid',
                            'speaker_name' => 'Ust. Burhani Lc',
                            'speaker_photo_url' => '/storage/tv-spotlight/ust.jpg',
                            'poster_image_url' => '/storage/tv-spotlight/kitab.jpg',
                        ],
                        'jumat_spotlight' => [
                            'khutbah_title' => 'Khutbah Jumat: Menjaga Lisan',
                            'khatib_name' => 'K.H. Ahmad Dahlan',
                            'khatib_photo_url' => '/storage/tv-spotlight/khatib.jpg',
                        ],
                    ],
                ],
            ]
        );

        $this->get('/jadwal-shalat?mosque=masjid-spotlight-test&preview=kajian')
            ->assertOk()
            ->assertSee('Pengajian Subuh Kitab Fathul Majid')
            ->assertSee('Ust. Burhani Lc')
            ->assertSee('/storage/tv-spotlight/ust.jpg', false)
            ->assertSee('/storage/tv-spotlight/kitab.jpg', false);

        $this->get('/jadwal-shalat?mosque=masjid-spotlight-test&preview=jumat')
            ->assertOk()
            ->assertSee('Khutbah Jumat: Menjaga Lisan')
            ->assertSee('K.H. Ahmad Dahlan')
            ->assertSee('Khatib')
            ->assertSee('/storage/tv-spotlight/khatib.jpg', false);
    }

    public function test_tv_watcher_state_hash_changes_on_mode_or_running_text_update(): void
    {
        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-watcher-test'],
            [
                'name' => 'Masjid Watcher',
                'city_id' => '1301',
                'is_active' => true,
                'settings' => [
                    'tv' => [
                        'display_mode' => 'normal',
                        'running_text' => 'Pengumuman Awal',
                    ],
                ],
            ]
        );

        $res1 = $this->getJson('/jadwal-shalat/data?mosque=masjid-watcher-test')
            ->assertOk()
            ->assertJsonStructure(['state_hash', 'running_text'])
            ->assertJsonPath('running_text', 'Pengumuman Awal');
        $hash1 = $res1->json('state_hash');

        // Same state returns identical hash
        $hash1Repeat = $this->getJson('/jadwal-shalat/data?mosque=masjid-watcher-test')->json('state_hash');
        $this->assertSame($hash1, $hash1Repeat);

        // Changing display_mode updates hash
        $mosque->update([
            'settings' => [
                'tv' => [
                    'display_mode' => 'jumat',
                    'running_text' => 'Pengumuman Awal',
                ],
            ],
        ]);
        $hash2 = $this->getJson('/jadwal-shalat/data?mosque=masjid-watcher-test')->json('state_hash');
        $this->assertNotSame($hash1, $hash2);

        // Changing running_text updates hash
        $mosque->update([
            'settings' => [
                'tv' => [
                    'display_mode' => 'jumat',
                    'running_text' => 'Pengumuman Baru Live',
                ],
            ],
        ]);
        $res3 = $this->getJson('/jadwal-shalat/data?mosque=masjid-watcher-test')
            ->assertJsonPath('running_text', 'Pengumuman Baru Live');
        $this->assertNotSame($hash2, $res3->json('state_hash'));
    }

    public function test_default_mode_shows_finance_slide_for_older_approved_transactions_and_mode_hening_poster(): void
    {
        $mosque = Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-default-finance'],
            [
                'name' => 'Masjid Default Finance',
                'city_id' => '1301',
                'is_active' => true,
            ]
        );

        // Approved transaction older than 30 days
        FinanceTransaction::create([
            'mosque_id' => $mosque->id,
            'entry_type' => 'income',
            'amount' => 1500000,
            'transaction_date' => now()->subDays(45),
            'status' => 'approved',
            'title' => 'Saldo Awal Kas',
        ]);

        $response = $this->get('/jadwal-shalat?mosque=masjid-default-finance');
        $response->assertOk()
            ->assertSee('data-slide-kind="media"', false)
            ->assertSee('data-slide-kind="info"', false)
            ->assertSee('Ringkasan Kas 30 Hari', false)
            ->assertSee('1.500.000', false)
            ->assertSee('MODE HENING MASJID', false)
            ->assertSee('HARAP TENANG', false);
    }

    public function test_tv_laporan_mode_exposes_detailed_categories_accounts_and_second_slide(): void
    {
        Mosque::query()->updateOrCreate(
            ['slug' => 'masjid-laporan-detail'],
            [
                'name' => 'Masjid Laporan Detail',
                'city_id' => '1301',
                'is_active' => true,
            ]
        );

        $json = $this->getJson('/jadwal-shalat/data?mosque=masjid-laporan-detail&preview=laporan')
            ->assertOk()
            ->assertJsonStructure([
                'finance_summary' => [
                    'expense_categories' => [['name', 'total', 'count', 'pct']],
                    'income_categories' => [['name', 'total', 'count', 'pct']],
                    'account_balances' => [['name', 'type', 'balance']],
                    'recent_expenses' => [['title', 'category', 'amount', 'date_label']],
                ],
            ]);

        $this->assertNotEmpty($json->json('finance_summary.expense_categories'));
        $this->assertNotEmpty($json->json('finance_summary.income_categories'));

        $this->get('/jadwal-shalat?mosque=masjid-laporan-detail&preview=laporan')
            ->assertOk()
            ->assertSee('Pengeluaran per Kategori')
            ->assertSee('Pemasukan per Kategori')
            ->assertSee('Rincian Pengeluaran &amp; Posisi Kas', false)
            ->assertSee('Listrik, Air &amp; Internet', false)
            ->assertSee('Posisi Saldo per Akun Kas');
    }
}
