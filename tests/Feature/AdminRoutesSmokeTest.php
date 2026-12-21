<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Asset;
use App\Models\Distribution;
use App\Models\Document;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\Event;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Jamaah;
use App\Models\Mosque;
use App\Models\Participant;
use App\Models\QurbanSaving;
use App\Models\Role;
use App\Models\Slaughtering;
use App\Models\User;
use App\Models\Volunteer;
use App\Models\WakafRecord;
use App\Models\WakafWakif;
use App\Models\ZakatMuzakki;
use Database\Seeders\AdminMvpSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private Mosque $mosque;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdminMvpSeeder::class);

        $this->mosque = Mosque::query()->where('is_active', true)->firstOrFail();

        $this->superAdmin = User::factory()->create([
            'mosque_id' => $this->mosque->id,
            'email_verified_at' => now(),
        ]);

        $roleId = Role::query()->where('slug', 'super-admin')->value('id');
        $this->superAdmin->roles()->sync([$roleId]);
    }

    public function test_super_admin_can_access_dashboard_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('dashboard'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();

        $adminHome = $this->actingAs($this->superAdmin)->get(route('admin.home'));
        $this->assertNotEquals(500, $adminHome->getStatusCode());
        $adminHome->assertRedirect(route('dashboard'));
    }

    public function test_super_admin_can_access_finance_routes(): void
    {
        $routes = [
            route('finance.index'),
            route('finance.pending'),
            route('finance-categories.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($this->superAdmin)->get($url);
            $this->assertNotEquals(500, $response->getStatusCode(), "Error 500 on $url");
            $response->assertOk();
        }

        // Test show & edit with seeded transaction
        $tx = FinanceTransaction::query()->where('mosque_id', $this->mosque->id)->first();
        if ($tx) {
            $showRes = $this->actingAs($this->superAdmin)->get(route('finance.show', $tx));
            $this->assertNotEquals(500, $showRes->getStatusCode());
            $showRes->assertOk();
        }
    }

    public function test_super_admin_can_access_donation_routes(): void
    {
        $routes = [
            route('donations.index'),
            route('donors.index'),
            route('donation-categories.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($this->superAdmin)->get($url);
            $this->assertNotEquals(500, $response->getStatusCode(), "Error 500 on $url");
            $response->assertOk();
        }

        $donation = Donation::query()->where('mosque_id', $this->mosque->id)->first();
        if ($donation) {
            $showRes = $this->actingAs($this->superAdmin)->get(route('donations.show', $donation));
            $this->assertNotEquals(500, $showRes->getStatusCode());
            $showRes->assertOk();
        }
    }

    public function test_super_admin_can_access_schedule_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('schedules.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_super_admin_can_access_event_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('events.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();

        $event = Event::query()->where('mosque_id', $this->mosque->id)->first();
        if ($event) {
            $showRes = $this->actingAs($this->superAdmin)->get(route('events.show', $event));
            $this->assertNotEquals(500, $showRes->getStatusCode());
            $showRes->assertOk();
        }
    }

    public function test_super_admin_can_access_jamaah_routes(): void
    {
        Jamaah::query()->firstOrCreate(
            ['mosque_id' => $this->mosque->id, 'phone' => '081299990001'],
            ['name' => 'Ahmad Jamaah', 'category' => 'warga', 'status' => 'active']
        );

        $response = $this->actingAs($this->superAdmin)->get(route('jamaahs.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();

        $jamaah = Jamaah::query()->where('mosque_id', $this->mosque->id)->first();
        $showRes = $this->actingAs($this->superAdmin)->get(route('jamaahs.show', $jamaah));
        $this->assertNotEquals(500, $showRes->getStatusCode());
        $showRes->assertOk();
    }

    public function test_super_admin_can_access_asset_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('assets.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();

        $asset = Asset::query()->where('mosque_id', $this->mosque->id)->first();
        if ($asset) {
            $showRes = $this->actingAs($this->superAdmin)->get(route('assets.show', $asset));
            $this->assertNotEquals(500, $showRes->getStatusCode());
            $showRes->assertOk();
        }
    }

    public function test_super_admin_can_access_document_routes(): void
    {
        Document::query()->firstOrCreate(
            ['mosque_id' => $this->mosque->id, 'title' => 'SK DKM'],
            ['category' => 'legalitas', 'file_path' => 'docs/sk.pdf', 'created_by' => $this->superAdmin->id]
        );

        $response = $this->actingAs($this->superAdmin)->get(route('documents.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();

        $doc = Document::query()->where('mosque_id', $this->mosque->id)->first();
        $showRes = $this->actingAs($this->superAdmin)->get(route('documents.show', $doc));
        $this->assertNotEquals(500, $showRes->getStatusCode());
        $showRes->assertOk();
    }

    public function test_super_admin_can_access_announcement_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('announcements.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_super_admin_can_access_report_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('reports.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_super_admin_can_access_audit_log_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('audit-logs.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_super_admin_can_access_settings_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('settings.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_super_admin_can_access_notification_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('notifications.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_super_admin_can_access_zakat_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('zakat.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_super_admin_can_access_wakaf_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('wakaf.index'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_super_admin_can_access_qurban_routes(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Peternakan Jaya',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $saving = QurbanSaving::query()->create([
            'mosque_id' => $this->mosque->id,
            'user_id' => $this->superAdmin->id,
            'target_amount' => 3000000,
            'current_balance' => 1500000,
            'status' => 'active',
        ]);

        $participant = Participant::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'qurban_saving_id' => $saving->id,
            'name' => 'Peserta Test',
            'phone' => '081234567890',
            'amount_due' => 3000000,
            'amount_paid' => 1500000,
            'payment_status' => 'partial',
        ]);

        $slaughtering = Slaughtering::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'date' => now()->toDateString(),
            'location' => 'Masjid',
            'distribution_status' => 'pending',
        ]);

        $volunteer = Volunteer::query()->create([
            'mosque_id' => $this->mosque->id,
            'name' => 'Relawan Test',
            'phone' => '081234567891',
            'role_type' => 'administrasi',
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $distribution = Distribution::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'slaughtering_id' => $slaughtering->id,
            'recipient_name' => 'Mustahik Test',
            'recipient_type' => 'mustahik',
            'package_count' => 1,
            'status' => 'pending',
        ]);

        $endpoints = [
            route('qurban.index'),
            route('qurban.dashboard'),
            route('animals.index'),
            route('animals.show', $animal),
            route('participants.index'),
            route('participants.show', $participant),
            route('savings.index'),
            route('savings.show', $saving),
            route('slaughterings.index'),
            route('slaughterings.show', $slaughtering),
            route('volunteers.index'),
            route('volunteers.show', $volunteer),
            route('distributions.index'),
            route('distributions.show', $distribution),
        ];

        foreach ($endpoints as $url) {
            $response = $this->actingAs($this->superAdmin)->get($url);
            $this->assertNotEquals(500, $response->getStatusCode(), "Error 500 on $url");
            $response->assertOk();
        }
    }

    public function test_super_admin_can_access_profile_routes(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('profile.edit'));
        $this->assertNotEquals(500, $response->getStatusCode());
        $response->assertOk();
    }

    public function test_public_and_web_get_routes_render_without_500(): void
    {
        $publicRoutes = [
            route('public.landing'),
            route('public.home'),
            route('public.profile'),
            route('public.schedule'),
            route('public.events'),
            route('public.announcements'),
            route('public.donation'),
            route('public.finance-report'),
            route('public.contact'),
            route('public.prayer-times'),
            route('public.social.feed'),
            route('public.social.explore'),
        ];

        foreach ($publicRoutes as $url) {
            $response = $this->get($url);
            $this->assertNotEquals(500, $response->getStatusCode(), "Error 500 on public route $url");
            $this->assertTrue(in_array($response->getStatusCode(), [200, 302]));
        }
    }

    public function test_automated_sweep_all_registered_admin_get_routes_no_500(): void
    {
        // Seed any missing sample data for parameter binding
        $animal = Animal::query()->firstOrCreate(
            ['mosque_id' => $this->mosque->id, 'supplier' => 'Peternakan Sweep'],
            [
                'type' => 'kambing',
                'weight' => 30,
                'price' => 3000000,
                'location' => 'Masjid',
                'slaughter_type' => 'onsite',
                'status' => 'available',
                'qr_token' => (string) Str::uuid(),
            ]
        );

        $saving = QurbanSaving::query()->firstOrCreate(
            ['mosque_id' => $this->mosque->id, 'user_id' => $this->superAdmin->id],
            ['target_amount' => 3000000, 'current_balance' => 1000000, 'status' => 'active']
        );

        $participant = Participant::query()->firstOrCreate(
            ['mosque_id' => $this->mosque->id, 'name' => 'Peserta Sweep'],
            [
                'animal_id' => $animal->id,
                'phone' => '081234567899',
                'amount_due' => 3000000,
                'amount_paid' => 1000000,
                'payment_status' => 'partial',
            ]
        );

        $slaughtering = Slaughtering::query()->firstOrCreate(
            ['mosque_id' => $this->mosque->id, 'animal_id' => $animal->id],
            ['date' => now()->toDateString(), 'location' => 'Masjid', 'distribution_status' => 'pending']
        );

        $volunteer = Volunteer::query()->firstOrCreate(
            ['mosque_id' => $this->mosque->id, 'name' => 'Relawan Sweep'],
            ['phone' => '081234567898', 'role_type' => 'administrasi', 'qr_token' => (string) Str::uuid(), 'is_active' => true]
        );

        $distribution = Distribution::query()->firstOrCreate(
            ['mosque_id' => $this->mosque->id, 'recipient_name' => 'Mustahik Sweep'],
            ['animal_id' => $animal->id, 'recipient_type' => 'mustahik', 'package_count' => 1, 'status' => 'pending']
        );

        $paramMapping = [
            'saving' => $saving->id,
            'animal' => $animal->id,
            'participant' => $participant->id,
            'slaughtering' => $slaughtering->id,
            'volunteer' => $volunteer->id,
            'distribution' => $distribution->id,
            'donation' => Donation::query()->where('mosque_id', $this->mosque->id)->value('id'),
            'donationCategory' => DonationCategory::query()->where('mosque_id', $this->mosque->id)->value('id'),
            'financeTransaction' => FinanceTransaction::query()->where('mosque_id', $this->mosque->id)->value('id'),
            'financeCategory' => FinanceCategory::query()->where('mosque_id', $this->mosque->id)->value('id'),
            'event' => Event::query()->where('mosque_id', $this->mosque->id)->value('id'),
            'asset' => Asset::query()->where('mosque_id', $this->mosque->id)->value('id'),
            'document' => Document::query()->where('mosque_id', $this->mosque->id)->value('id'),
            'jamaah' => Jamaah::query()->where('mosque_id', $this->mosque->id)->value('id'),
        ];

        $testedCount = 0;
        foreach (Route::getRoutes() as $route) {
            if (!in_array('GET', $route->methods())) {
                continue;
            }

            $uri = $route->uri();

            // Skip internal / debug routes or raw file downloads
            if (
                str_starts_with($uri, '_') ||
                str_starts_with($uri, 'sanctum') ||
                str_starts_with($uri, 'storage') ||
                str_contains($uri, '{token}') ||
                str_contains($uri, '{hash}') ||
                str_ends_with($uri, 'download') ||
                str_ends_with($uri, 'export') ||
                $uri === 'up'
            ) {
                continue;
            }

            // Fill parameters if any
            $params = $route->parameterNames();
            $url = $uri;
            $canTest = true;
            foreach ($params as $param) {
                if (isset($paramMapping[$param]) && $paramMapping[$param]) {
                    $url = str_replace('{' . $param . '}', (string) $paramMapping[$param], $url);
                } else {
                    $canTest = false;
                    break;
                }
            }

            if (!$canTest) {
                continue;
            }

            $response = $this->actingAs($this->superAdmin)->get('/' . ltrim($url, '/'));

            $this->assertNotEquals(
                500,
                $response->getStatusCode(),
                "CRITICAL: Route [GET /{$url}] produced HTTP 500 error!"
            );

            $this->assertTrue(
                in_array($response->getStatusCode(), [200, 301, 302, 403, 404]),
                "Unexpected status code [{$response->getStatusCode()}] for [GET /{$url}]"
            );

            $testedCount++;
        }

        $this->assertGreaterThan(30, $testedCount, "At least 30 GET routes should have been tested.");
    }
}
