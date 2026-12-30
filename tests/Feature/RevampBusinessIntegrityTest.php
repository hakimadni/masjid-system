<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Announcement;
use App\Models\Asset;
use App\Models\Document;
use App\Models\Donation;
use App\Models\Event;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Jamaah;
use App\Models\Mosque;
use App\Models\Participant;
use App\Models\Role;
use App\Models\User;
use App\Models\WakafRecord;
use App\Models\ZakatMuzakki;
use Database\Seeders\AdminMvpSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RevampBusinessIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AdminMvpSeeder::class);
    }

    private function userForMosque(Mosque $mosque, string $roleSlug): User
    {
        $user = User::factory()->create(['mosque_id' => $mosque->id]);
        $user->roles()->sync([Role::query()->where('slug', $roleSlug)->value('id')]);

        return $user;
    }

    private function otherMosque(): Mosque
    {
        return Mosque::query()->create([
            'name' => 'Masjid Tetangga',
            'slug' => 'masjid-tetangga-'.str()->random(4),
            'is_active' => true,
        ]);
    }

    public function test_inertia_shares_flash_messages_and_settings_preserve_tv_config(): void
    {
        $mosque = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $mosque->update([
            'settings' => [
                'tv' => ['display_mode' => 'jumat', 'slide_interval_seconds' => 15],
                'show_public_report' => false,
            ],
        ]);

        $admin = $this->userForMosque($mosque, 'super-admin');

        $response = $this->actingAs($admin)->patch(route('settings.update'), [
            'name' => $mosque->name,
            'address' => 'Jl. Amanah No. 1',
            'settings' => [
                'show_public_report' => true,
                'show_donation_page' => true,
                'show_events' => true,
                'show_announcements' => true,
                'show_prayer_schedule' => true,
                'show_contact' => true,
                'donation_bank_name' => 'Bank Muamalat',
                'donation_account_number' => '3010012345',
                'donation_account_holder' => 'DKM Masjid Default',
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Pengaturan masjid berhasil diperbarui.');

        $mosque->refresh();
        $this->assertSame('jumat', $mosque->settings['tv']['display_mode'] ?? null);
        $this->assertSame(15, $mosque->settings['tv']['slide_interval_seconds'] ?? null);
        $this->assertTrue((bool) ($mosque->settings['show_public_report'] ?? false));
        $this->assertSame('3010012345', $mosque->settings['donation_account_number'] ?? null);

        $this->actingAs($admin)
            ->withSession(['success' => 'Flash OK'])
            ->get(route('settings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('flash.success', 'Flash OK'));
    }

    public function test_public_portal_routes_render_real_data_without_sql_crash(): void
    {
        $mosque = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $mosque->update([
            'settings' => [
                'show_public_report' => true,
                'show_donation_page' => true,
                'show_events' => true,
                'show_announcements' => true,
                'show_prayer_schedule' => true,
                'show_contact' => true,
                'donation_bank_name' => 'BSI Resmi',
                'donation_account_number' => '9988776655',
                'donation_account_holder' => 'DKM Resmi',
            ],
        ]);

        Event::query()->create([
            'mosque_id' => $mosque->id,
            'title' => 'Kajian Subuh',
            'start_at' => now()->addDays(2),
            'location' => 'Aula Utama',
            'status' => 'published',
        ]);

        Announcement::query()->create([
            'mosque_id' => $mosque->id,
            'title' => 'Kerja Bakti Ahad',
            'content' => 'Mari bergotong royong membersihkan masjid.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/portal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('todayPrayerTimes.subuh')
                ->where('upcomingEvents', fn ($events) => count($events) >= 1)
                ->where('latestAnnouncements', fn ($items) => count($items) >= 1));

        $this->get('/kajian')->assertOk();
        $this->get('/pengumuman')->assertOk();
        $this->get('/jadwal')->assertOk();
        $this->get('/social/feed')->assertOk();

        $this->get('/donasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Donation')
                ->where('settings.bank_accounts.0.account_number', '9988776655'));

        $this->get('/laporan-keuangan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/FinanceReport')
                ->has('financeData.income_by_category')
                ->has('financeData.expense_by_category')
                ->has('financeData.accounts')
                ->has('financeData.recent_expenses')
                ->has('financeData.totals.absorption_pct'));
    }

    public function test_document_upload_status_update_download_and_tenant_isolation(): void
    {
        Storage::fake('public');

        $mosqueA = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $mosqueB = $this->otherMosque();
        $adminA = $this->userForMosque($mosqueA, 'super-admin');
        $adminB = $this->userForMosque($mosqueB, 'super-admin');

        $this->actingAs($adminA)->post(route('documents.store'), [
            'title' => 'SK Pengurus DKM',
            'category' => 'sk-pengurus',
            'status' => 'draft',
            'file' => UploadedFile::fake()->create('sk-dkm.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $document = Document::query()->where('title', 'SK Pengurus DKM')->firstOrFail();
        $this->assertSame($mosqueA->id, $document->mosque_id);

        $this->actingAs($adminA)->patch(route('documents.update-status', $document), [
            'status' => 'published',
        ])->assertRedirect();

        $this->assertSame('published', $document->fresh()->status);

        $this->actingAs($adminA)
            ->get(route('documents.download', $document))
            ->assertOk();

        $this->actingAs($adminB)
            ->get(route('documents.download', $document))
            ->assertNotFound();

        $this->actingAs($adminB)
            ->delete(route('documents.destroy', $document))
            ->assertNotFound();
    }

    public function test_wakaf_crud_and_received_status_creates_idempotent_finance_entry(): void
    {
        $mosqueA = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $mosqueB = $this->otherMosque();
        $adminA = $this->userForMosque($mosqueA, 'super-admin');
        $adminB = $this->userForMosque($mosqueB, 'super-admin');

        $this->actingAs($adminA)->post(route('wakaf.store'), [
            'wakaf_type' => 'uang',
            'amount' => 1500000,
            'purpose' => 'Wakaf Karpet',
            'status' => 'pledged',
        ])->assertRedirect();

        $record = WakafRecord::query()->where('purpose', 'Wakaf Karpet')->firstOrFail();

        $this->actingAs($adminA)->put(route('wakaf.update', $record), [
            'wakaf_type' => 'uang',
            'amount' => 2000000,
            'purpose' => 'Wakaf Karpet Utama',
        ])->assertRedirect();

        $this->assertSame('Wakaf Karpet Utama', $record->fresh()->purpose);

        $this->actingAs($adminA)->patch(route('wakaf.status', $record), [
            'status' => 'received',
        ])->assertRedirect();

        $this->actingAs($adminA)->patch(route('wakaf.status', $record), [
            'status' => 'received',
        ])->assertRedirect();

        $this->assertSame(
            1,
            FinanceTransaction::query()->where('reference_no', 'WKF-IN-'.$record->id)->count()
        );

        $this->actingAs($adminB)
            ->patch(route('wakaf.status', $record), ['status' => 'cancelled'])
            ->assertNotFound();
    }

    public function test_zakat_confirmation_is_idempotent_and_tenant_isolated(): void
    {
        $mosqueA = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $mosqueB = $this->otherMosque();
        $adminA = $this->userForMosque($mosqueA, 'super-admin');
        $adminB = $this->userForMosque($mosqueB, 'super-admin');

        $this->actingAs($adminA)->post(route('zakat.muzakki.store'), [
            'name' => 'Bapak Fulan',
            'zakat_type' => 'fitrah',
            'payment_form' => 'uang',
            'money_amount' => 50000,
            'rice_amount' => 0,
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $muzakki = ZakatMuzakki::query()->where('name', 'Bapak Fulan')->firstOrFail();

        $this->actingAs($adminA)->patch(route('zakat.muzakki.status', $muzakki), ['status' => 'confirmed'])->assertRedirect();
        $this->actingAs($adminA)->patch(route('zakat.muzakki.status', $muzakki), ['status' => 'confirmed'])->assertRedirect();

        $this->assertSame(
            1,
            FinanceTransaction::query()->where('reference_no', 'ZKT-IN-'.$muzakki->id)->count()
        );

        $this->actingAs($adminB)
            ->patch(route('zakat.muzakki.status', $muzakki), ['status' => 'rejected'])
            ->assertNotFound();
    }

    public function test_jamaah_mustahik_masking_and_tenant_isolation(): void
    {
        $mosqueA = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $mosqueB = $this->otherMosque();
        $sekretarisA = $this->userForMosque($mosqueA, 'sekretaris');
        $adminB = $this->userForMosque($mosqueB, 'super-admin');

        $mustahik = Jamaah::query()->create([
            'mosque_id' => $mosqueA->id,
            'name' => 'Ibu Rahmah',
            'category' => 'mustahik',
            'phone' => '081234567890',
            'email' => 'rahmah@example.com',
            'address' => 'Jl. Rahasia No. 99',
            'status' => 'active',
        ]);

        // Sekretaris has jamaah.view but NOT jamaah.sensitive.view
        $this->actingAs($sekretarisA)
            ->get(route('jamaahs.show', $mustahik))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('jamaah.is_masked', true)
                ->where('jamaah.phone', fn ($phone) => $phone !== '081234567890'));

        $this->actingAs($adminB)
            ->put(route('jamaahs.update', $mustahik), [
                'name' => 'Hacked',
                'category' => 'umum',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->actingAs($adminB)
            ->delete(route('jamaahs.destroy', $mustahik))
            ->assertNotFound();
    }

    public function test_anonymous_donation_and_rejection_unlinks_finance_and_tenant_isolation(): void
    {
        $mosqueA = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $mosqueB = $this->otherMosque();
        $bendaharaA = $this->userForMosque($mosqueA, 'bendahara');
        $bendaharaB = $this->userForMosque($mosqueB, 'bendahara');

        $this->actingAs($bendaharaA)->post(route('donations.store'), [
            'is_anonymous' => true,
            'campaign' => 'Infaq Pembangunan',
            'amount' => 500000,
            'method' => 'qris',
            'status' => 'confirmed',
            'donation_date' => now()->toDateString(),
        ])->assertRedirect();

        $donation = Donation::query()->where('campaign', 'Infaq Pembangunan')->firstOrFail();
        $this->assertTrue($donation->is_anonymous);
        $this->assertNotNull($donation->finance_transaction_id);

        $this->actingAs($bendaharaB)
            ->patch(route('donations.update-status', $donation), ['status' => 'rejected'])
            ->assertNotFound();

        $this->actingAs($bendaharaA)
            ->patch(route('donations.update-status', $donation), ['status' => 'rejected'])
            ->assertRedirect();

        $donation->refresh();
        $this->assertSame('rejected', $donation->status);
        $this->assertNull($donation->finance_transaction_id);
    }

    public function test_report_exports_work_for_all_types_with_formula_protection(): void
    {
        $mosque = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $bendahara = $this->userForMosque($mosque, 'bendahara');

        $account = FinanceAccount::query()->where('mosque_id', $mosque->id)->firstOrFail();
        $incomeCategory = FinanceCategory::query()->where('mosque_id', $mosque->id)->where('entry_type', 'income')->firstOrFail();

        FinanceTransaction::query()->create([
            'mosque_id' => $mosque->id,
            'finance_account_id' => $account->id,
            'finance_category_id' => $incomeCategory->id,
            'entry_type' => 'income',
            'title' => '=SUM(A1:A2)',
            'transaction_date' => now()->toDateString(),
            'amount' => 100000,
            'status' => 'approved',
            'payment_method' => 'cash',
            'reference_no' => 'FIN-CSV-TEST',
        ]);

        Donation::query()->create([
            'mosque_id' => $mosque->id,
            'campaign' => 'Infaq CSV',
            'amount' => 250000,
            'method' => 'qris',
            'status' => 'confirmed',
            'donation_date' => now()->toDateString(),
        ]);

        Asset::query()->create([
            'mosque_id' => $mosque->id,
            'name' => 'Sound System Utama',
            'category' => 'Elektronik',
            'location' => 'Aula Utama',
            'quantity' => 2,
            'condition' => 'baik',
            'status' => 'active',
        ]);

        $finCsv = $this->actingAs($bendahara)->get(route('reports.export', ['type' => 'keuangan']))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=SUM(A1:A2)", $finCsv);

        $donCsv = $this->actingAs($bendahara)->get(route('reports.export', ['type' => 'donasi']))->assertOk()->streamedContent();
        $this->assertStringContainsString('qris', $donCsv);

        $assetCsv = $this->actingAs($bendahara)->get(route('reports.export', ['type' => 'aset']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Aula Utama', $assetCsv);
    }

    public function test_public_qr_endpoint_does_not_leak_participant_pii(): void
    {
        $mosque = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();

        $animal = Animal::query()->create([
            'mosque_id' => $mosque->id,
            'type' => 'sapi',
            'weight' => 450,
            'price' => 21000000,
            'supplier' => 'Peternak Berkah',
            'location' => 'Kandang A',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => 'qr-animal-secret-test',
        ]);

        Participant::query()->create([
            'mosque_id' => $mosque->id,
            'animal_id' => $animal->id,
            'name' => 'Peserta Rahasia',
            'phone' => '081999888777',
            'amount_due' => 3000000,
            'amount_paid' => 3000000,
            'payment_status' => 'paid',
        ]);

        $response = $this->getJson('/api/qr/animals/qr-animal-secret-test')
            ->assertOk()
            ->assertJsonFragment(['participants_count' => 1]);

        $this->assertStringNotContainsString('081999888777', $response->getContent());
        $this->assertStringNotContainsString('Peserta Rahasia', $response->getContent());
    }

    public function test_qurban_and_schedule_validation_invariants_prevent_invalid_states(): void
    {
        $mosque = Mosque::query()->where('slug', 'default-masjid')->firstOrFail();
        $admin = $this->userForMosque($mosque, 'super-admin');

        $cow = Animal::query()->create([
            'mosque_id' => $mosque->id,
            'type' => 'sapi',
            'weight' => 420,
            'price' => 21000000,
            'supplier' => 'Supplier Sapi',
            'location' => 'Kandang B',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => 'qr-cow-invariant-test',
        ]);

        Participant::query()->create([
            'mosque_id' => $mosque->id,
            'animal_id' => $cow->id,
            'name' => 'Peserta 1',
            'phone' => '08111',
            'slot_number' => 1,
            'amount_due' => 3000000,
            'amount_paid' => 0,
            'payment_status' => 'unpaid',
        ]);
        Participant::query()->create([
            'mosque_id' => $mosque->id,
            'animal_id' => $cow->id,
            'name' => 'Peserta 2',
            'phone' => '08222',
            'slot_number' => 2,
            'amount_due' => 3000000,
            'amount_paid' => 0,
            'payment_status' => 'unpaid',
        ]);

        // Cannot shrink cow with 2 participants into kambing
        $this->actingAs($admin)->put(route('animals.update', $cow), [
            'type' => 'kambing',
            'weight' => 40,
            'price' => 3000000,
            'supplier' => 'Supplier Sapi',
            'location' => 'Kandang B',
            'slaughter_type' => 'onsite',
        ])->assertSessionHasErrors('type');

        // Duplicate slaughtering for same animal returns 422 validation error, not 500
        $this->actingAs($admin)->post(route('slaughterings.store'), [
            'animal_id' => $cow->id,
            'date' => now()->toDateString(),
            'location' => 'Area Potong',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('slaughterings.store'), [
            'animal_id' => $cow->id,
            'date' => now()->toDateString(),
            'location' => 'Area Potong',
        ])->assertSessionHasErrors('animal_id');

        // Sending service payload to store-prayer fails cleanly with 422 instead of 500
        $this->actingAs($admin)->post(route('schedules.store-prayer'), [
            'kind' => 'service',
            'title' => 'Salah Route',
            'role_type' => 'imam',
            'person_name' => 'Ustadz',
            'scheduled_at' => now()->toDateTimeString(),
            'status' => 'draft',
        ])->assertSessionHasErrors(['kind', 'schedule_date', 'prayer_name']);
    }
}
