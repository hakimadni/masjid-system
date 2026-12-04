<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Distribution;
use App\Models\Mosque;
use App\Models\Participant;
use App\Models\QurbanSaving;
use App\Models\Role;
use App\Models\Slaughtering;
use App\Models\User;
use App\Models\Volunteer;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class QurbanModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Mosque $mosque;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->mosque = Mosque::query()->firstOrCreate(
            ['slug' => 'default-masjid'],
            ['name' => 'Masjid Utama', 'is_active' => true]
        );

        $this->admin = User::factory()->create([
            'mosque_id' => $this->mosque->id,
            'email_verified_at' => now(),
        ]);

        $roleId = Role::query()->where('slug', 'super-admin')->value('id');
        $this->admin->roles()->sync([$roleId]);
    }

    // ==========================================
    // 1. Dashboard Qurban
    // ==========================================

    public function test_user_can_access_qurban_dashboard_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/qurban/dashboard');

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->has('analytics')
            ->has('recent_savings')
            ->has('recent_animals')
            ->has('recent_slaughterings')
        );
    }

    public function test_user_can_access_qurban_index_route(): void
    {
        $response = $this->actingAs($this->admin)->get('/qurban');

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard')
            ->has('analytics')
        );
    }

    // ==========================================
    // 2. Hewan (Animals)
    // ==========================================

    public function test_user_can_view_animals_index(): void
    {
        Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Peternakan Berkah',
            'location' => 'Kandang A',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('animals.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Animals/Index')
            ->has('animals.data', 1)
        );
    }

    public function test_user_can_store_animal(): void
    {
        $payload = [
            'type' => 'sapi',
            'weight' => 350,
            'price' => 21000000,
            'supplier' => 'Mitra Ternak Jaya',
            'location' => 'Kandang B',
            'slaughter_type' => 'onsite',
            'status' => 'available',
        ];

        $response = $this->actingAs($this->admin)->post(route('animals.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('animals', [
            'type' => 'sapi',
            'weight' => 350,
            'supplier' => 'Mitra Ternak Jaya',
        ]);
    }

    public function test_user_can_view_animal_show(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 28,
            'price' => 2800000,
            'supplier' => 'Pak Haji',
            'location' => 'Halaman Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('animals.show', $animal));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Animals/Show')
            ->where('animal.id', $animal->id)
            ->where('animal.type', 'kambing')
        );
    }

    public function test_user_can_update_animal(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 25,
            'price' => 2500000,
            'supplier' => 'Pak RT',
            'location' => 'Kandang Utama',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $response = $this->actingAs($this->admin)->put(route('animals.update', $animal), [
            'type' => 'kambing',
            'weight' => 32,
            'price' => 3200000,
            'supplier' => 'Pak RT Baru',
            'location' => 'Kandang Utama',
            'slaughter_type' => 'onsite',
            'status' => 'available',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('animals', [
            'id' => $animal->id,
            'weight' => 32,
            'supplier' => 'Pak RT Baru',
        ]);
    }

    public function test_user_can_delete_animal(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 20,
            'price' => 2000000,
            'supplier' => 'Supplier C',
            'location' => 'Halaman Belakang',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $response = $this->actingAs($this->admin)->delete(route('animals.destroy', $animal));

        $response->assertRedirect();
        $this->assertModelMissing($animal);
    }

    // ==========================================
    // 3. Peserta (Participants)
    // ==========================================

    public function test_user_can_view_participants_index(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        Participant::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'name' => 'Fulan bin Fulan',
            'phone' => '08123456789',
            'amount_due' => 3000000,
            'amount_paid' => 3000000,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('participants.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Participants/Index')
            ->has('participants.data', 1)
            ->has('animals')
            ->has('savings')
        );
    }

    public function test_user_can_store_participant(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $payload = [
            'animal_id' => $animal->id,
            'name' => 'Ahmad Sholihin',
            'phone' => '08987654321',
            'amount_due' => 3000000,
            'amount_paid' => 1500000,
            'payment_status' => 'partial',
        ];

        $response = $this->actingAs($this->admin)->post(route('participants.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('participants', [
            'name' => 'Ahmad Sholihin',
            'phone' => '08987654321',
            'payment_status' => 'partial',
        ]);
    }

    public function test_user_can_view_participant_show(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $participant = Participant::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'name' => 'Budi Santoso',
            'phone' => '08111222333',
            'amount_due' => 3000000,
            'amount_paid' => 3000000,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('participants.show', $participant));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Participants/Show')
            ->where('participant.id', $participant->id)
            ->where('participant.name', 'Budi Santoso')
        );
    }

    public function test_user_can_update_participant(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $participant = Participant::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'name' => 'Siti Aisyah',
            'phone' => '08222333444',
            'amount_due' => 3000000,
            'amount_paid' => 1000000,
            'payment_status' => 'partial',
        ]);

        $response = $this->actingAs($this->admin)->put(route('participants.update', $participant), [
            'animal_id' => $animal->id,
            'name' => 'Siti Aisyah Update',
            'phone' => '08222333444',
            'amount_due' => 3000000,
            'amount_paid' => 3000000,
            'payment_status' => 'paid',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('participants', [
            'id' => $participant->id,
            'name' => 'Siti Aisyah Update',
            'payment_status' => 'paid',
        ]);
    }

    public function test_user_can_run_auto_group_participants(): void
    {
        $response = $this->actingAs($this->admin)->post(route('participants.auto-group'));

        $response->assertRedirect();
    }

    public function test_user_can_delete_participant(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $participant = Participant::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'name' => 'Peserta Hapus',
            'phone' => '08555666777',
            'amount_due' => 3000000,
            'amount_paid' => 0,
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('participants.destroy', $participant));

        $response->assertRedirect();
        $this->assertModelMissing($participant);
    }

    // ==========================================
    // 4. Tabungan (Savings)
    // ==========================================

    public function test_user_can_view_savings_index(): void
    {
        QurbanSaving::query()->create([
            'mosque_id' => $this->mosque->id,
            'user_id' => $this->admin->id,
            'target_amount' => 3000000,
            'current_balance' => 1500000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('savings.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Admin/Qurban/Index')
            ->has('savings.data', 1)
            ->has('summary')
            ->has('users')
        );
    }

    public function test_user_can_store_saving(): void
    {
        $payload = [
            'user_id' => $this->admin->id,
            'target_amount' => 3500000,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)->post(route('savings.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('qurban_savings', [
            'user_id' => $this->admin->id,
            'target_amount' => 3500000,
        ]);
    }

    public function test_user_can_view_saving_show(): void
    {
        $saving = QurbanSaving::query()->create([
            'mosque_id' => $this->mosque->id,
            'user_id' => $this->admin->id,
            'target_amount' => 4000000,
            'current_balance' => 2000000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('savings.show', $saving));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('QurbanSavings/Show')
            ->where('saving.id', $saving->id)
            ->where('saving.target_amount', '4000000.00')
        );
    }

    public function test_user_can_topup_saving(): void
    {
        $saving = QurbanSaving::query()->create([
            'mosque_id' => $this->mosque->id,
            'user_id' => $this->admin->id,
            'target_amount' => 3000000,
            'current_balance' => 500000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post(route('savings.topup', $saving), [
            'amount' => 500000,
            'notes' => 'Setoran bulan Oktober',
        ]);

        $response->assertRedirect();
        $this->assertEquals(1000000, (float) $saving->fresh()->current_balance);
    }

    public function test_user_can_withdraw_saving(): void
    {
        $saving = QurbanSaving::query()->create([
            'mosque_id' => $this->mosque->id,
            'user_id' => $this->admin->id,
            'target_amount' => 3000000,
            'current_balance' => 1500000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->post(route('savings.withdraw', $saving), [
            'amount' => 500000,
            'notes' => 'Tarik tabungan',
        ]);

        $response->assertRedirect();
        $this->assertEquals(1000000, (float) $saving->fresh()->current_balance);
    }

    public function test_user_can_delete_saving(): void
    {
        $saving = QurbanSaving::query()->create([
            'mosque_id' => $this->mosque->id,
            'user_id' => $this->admin->id,
            'target_amount' => 3000000,
            'current_balance' => 0,
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('savings.destroy', $saving));

        $response->assertRedirect();
        $this->assertModelMissing($saving);
    }

    // ==========================================
    // 5. Penyembelihan (Slaughterings)
    // ==========================================

    public function test_user_can_view_slaughterings_index(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'sapi',
            'weight' => 350,
            'price' => 20000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        Slaughtering::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'date' => now()->toDateString(),
            'location' => 'Halaman Samping',
            'distribution_status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->get(route('slaughterings.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Slaughterings/Index')
            ->has('slaughterings.data', 1)
            ->has('animals')
        );
    }

    public function test_user_can_store_slaughtering(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $payload = [
            'animal_id' => $animal->id,
            'date' => now()->addDays(1)->toDateString(),
            'location' => 'Area Potong Utama',
            'distribution_status' => 'pending',
        ];

        $response = $this->actingAs($this->admin)->post(route('slaughterings.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('slaughterings', [
            'animal_id' => $animal->id,
            'location' => 'Area Potong Utama',
        ]);
    }

    public function test_user_can_view_slaughtering_show(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $slaughtering = Slaughtering::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'date' => now()->toDateString(),
            'location' => 'Area Sembelih',
            'distribution_status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->get(route('slaughterings.show', $slaughtering));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Slaughterings/Show')
            ->where('slaughtering.id', $slaughtering->id)
            ->has('animals')
            ->has('volunteers')
        );
    }

    public function test_user_can_update_slaughtering(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $slaughtering = Slaughtering::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'date' => now()->toDateString(),
            'location' => 'Lokasi Lama',
            'distribution_status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->put(route('slaughterings.update', $slaughtering), [
            'animal_id' => $animal->id,
            'date' => now()->addDays(2)->toDateString(),
            'location' => 'Lokasi Baru',
            'distribution_status' => 'in_progress',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('slaughterings', [
            'id' => $slaughtering->id,
            'location' => 'Lokasi Baru',
            'distribution_status' => 'in_progress',
        ]);
    }

    public function test_user_can_assign_volunteers_to_slaughtering(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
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
            'name' => 'Relawan Jagal',
            'phone' => '0812345678',
            'role_type' => 'penyembelih',
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->post(
            route('slaughterings.assign-volunteers', $slaughtering),
            ['volunteer_ids' => [$volunteer->id]]
        );

        $response->assertRedirect();
        $this->assertTrue($slaughtering->fresh()->volunteers->contains($volunteer->id));
    }

    public function test_user_can_mark_cut_slaughtering(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $slaughtering = Slaughtering::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'date' => now()->toDateString(),
            'location' => 'Masjid',
            'distribution_status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->post(
            route('slaughterings.mark-cut', $slaughtering),
            [
                'cut_time' => now()->toDateTimeString(),
                'meat_total_kg' => 22.5,
            ]
        );

        $response->assertRedirect();
        $fresh = $slaughtering->fresh();
        $this->assertEquals(22.5, (float) $fresh->meat_total_kg);
    }

    public function test_user_can_delete_slaughtering(): void
    {
        $animal = Animal::query()->create([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier',
            'location' => 'Masjid',
            'slaughter_type' => 'onsite',
            'status' => 'available',
            'qr_token' => (string) Str::uuid(),
        ]);

        $slaughtering = Slaughtering::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'date' => now()->toDateString(),
            'location' => 'Masjid',
            'distribution_status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('slaughterings.destroy', $slaughtering));

        $response->assertRedirect();
        $this->assertModelMissing($slaughtering);
    }

    // ==========================================
    // 6. Relawan (Volunteers)
    // ==========================================

    public function test_user_can_view_volunteers_index(): void
    {
        Volunteer::query()->create([
            'mosque_id' => $this->mosque->id,
            'name' => 'Relawan Pertama',
            'phone' => '0812345678',
            'role_type' => 'administrasi',
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('volunteers.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Volunteers/Index')
            ->has('volunteers.data', 1)
        );
    }

    public function test_user_can_store_volunteer(): void
    {
        $payload = [
            'name' => 'Relawan Baru',
            'phone' => '087788990011',
            'role_type' => 'distribusi',
            'is_active' => true,
        ];

        $response = $this->actingAs($this->admin)->post(route('volunteers.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('volunteers', [
            'name' => 'Relawan Baru',
            'role_type' => 'distribusi',
        ]);
    }

    public function test_user_can_view_volunteer_show(): void
    {
        $volunteer = Volunteer::query()->create([
            'mosque_id' => $this->mosque->id,
            'name' => 'Relawan Show',
            'phone' => '0811223344',
            'role_type' => 'dokumentasi',
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('volunteers.show', $volunteer));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Volunteers/Show')
            ->where('volunteer.id', $volunteer->id)
            ->where('volunteer.name', 'Relawan Show')
        );
    }

    public function test_user_can_update_volunteer(): void
    {
        $volunteer = Volunteer::query()->create([
            'mosque_id' => $this->mosque->id,
            'name' => 'Relawan Edit',
            'phone' => '0899887766',
            'role_type' => 'administrasi',
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->put(route('volunteers.update', $volunteer), [
            'name' => 'Relawan Terupdate',
            'phone' => '0899887766',
            'role_type' => 'penyembelih',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('volunteers', [
            'id' => $volunteer->id,
            'name' => 'Relawan Terupdate',
            'role_type' => 'penyembelih',
        ]);
    }

    public function test_user_can_download_volunteer_id_card_pdf(): void
    {
        $volunteer = Volunteer::query()->create([
            'mosque_id' => $this->mosque->id,
            'name' => 'Relawan Kartu',
            'phone' => '0899887766',
            'role_type' => 'administrasi',
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('volunteers.id-card-pdf', $volunteer));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type', ''));
    }

    public function test_user_can_download_batch_volunteer_id_card_pdf(): void
    {
        Volunteer::query()->create([
            'mosque_id' => $this->mosque->id,
            'name' => 'Relawan Kartu 1',
            'phone' => '0899887761',
            'role_type' => 'administrasi',
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('volunteers.id-card-batch-pdf'));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type', ''));
    }

    public function test_user_can_delete_volunteer(): void
    {
        $volunteer = Volunteer::query()->create([
            'mosque_id' => $this->mosque->id,
            'name' => 'Relawan Dihapus',
            'phone' => '0899887766',
            'role_type' => 'administrasi',
            'qr_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('volunteers.destroy', $volunteer));

        $response->assertRedirect();
        $this->assertModelMissing($volunteer);
    }

    // ==========================================
    // 7. Distribusi (Distributions)
    // ==========================================

    public function test_user_can_view_distributions_index(): void
    {
        Distribution::query()->create([
            'mosque_id' => $this->mosque->id,
            'recipient_name' => 'Mustahik 1',
            'recipient_type' => 'mustahik',
            'package_count' => 2,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->get(route('distributions.index'));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Distributions/Index')
            ->has('distributions.data', 1)
            ->has('slaughterings')
        );
    }

    public function test_user_can_store_distribution(): void
    {
        $payload = [
            'recipient_name' => 'Warga RT 05',
            'recipient_type' => 'penerima',
            'package_count' => 5,
            'status' => 'pending',
        ];

        $response = $this->actingAs($this->admin)->post(route('distributions.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('distributions', [
            'recipient_name' => 'Warga RT 05',
            'package_count' => 5,
        ]);
    }

    public function test_user_can_view_distribution_show(): void
    {
        $distribution = Distribution::query()->create([
            'mosque_id' => $this->mosque->id,
            'recipient_name' => 'Pak Joko',
            'recipient_type' => 'mustahik',
            'package_count' => 1,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->get(route('distributions.show', $distribution));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Distributions/Show')
            ->where('distribution.id', $distribution->id)
            ->where('distribution.recipient_name', 'Pak Joko')
        );
    }

    public function test_user_can_update_distribution(): void
    {
        $distribution = Distribution::query()->create([
            'mosque_id' => $this->mosque->id,
            'recipient_name' => 'Ibu Ani',
            'recipient_type' => 'mustahik',
            'package_count' => 1,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->put(route('distributions.update', $distribution), [
            'recipient_name' => 'Ibu Ani Update',
            'recipient_type' => 'mustahik',
            'package_count' => 3,
            'status' => 'pending',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('distributions', [
            'id' => $distribution->id,
            'recipient_name' => 'Ibu Ani Update',
            'package_count' => 3,
        ]);
    }

    public function test_user_can_mark_delivered_distribution(): void
    {
        $distribution = Distribution::query()->create([
            'mosque_id' => $this->mosque->id,
            'recipient_name' => 'Penerima Daging',
            'recipient_type' => 'mustahik',
            'package_count' => 1,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->post(route('distributions.mark-delivered', $distribution));

        $response->assertRedirect();
        $this->assertEquals('delivered', $distribution->fresh()->status);
        $this->assertNotNull($distribution->fresh()->delivered_at);
    }

    public function test_user_can_delete_distribution(): void
    {
        $distribution = Distribution::query()->create([
            'mosque_id' => $this->mosque->id,
            'recipient_name' => 'Hapus Distribusi',
            'recipient_type' => 'mustahik',
            'package_count' => 1,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->delete(route('distributions.destroy', $distribution));

        $response->assertRedirect();
        $this->assertModelMissing($distribution);
    }
}
