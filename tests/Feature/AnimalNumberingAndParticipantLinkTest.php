<?php

namespace Tests\Feature;

use App\Models\Animal;
use App\Models\Mosque;
use App\Models\Participant;
use App\Models\Role;
use App\Models\User;
use App\Services\AnimalService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AnimalNumberingAndParticipantLinkTest extends TestCase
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

    private function animalPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier Uji',
            'location' => 'Kandang Uji',
            'slaughter_type' => 'onsite',
            'status' => 'available',
        ], $overrides);
    }

    private function makeAnimal(array $overrides = []): Animal
    {
        return app(\App\Services\AnimalService::class)->create(array_merge([
            'mosque_id' => $this->mosque->id,
            'type' => 'kambing',
            'weight' => 30,
            'price' => 3000000,
            'supplier' => 'Supplier Uji',
            'location' => 'Kandang Uji',
            'slaughter_type' => 'onsite',
            'status' => 'available',
        ], $overrides));
    }

    // ==========================================
    // Nomor hewan otomatis per tahun
    // ==========================================

    public function test_animal_number_is_generated_sequentially_for_current_year(): void
    {
        $this->actingAs($this->admin)->post(route('animals.store'), $this->animalPayload());
        $this->actingAs($this->admin)->post(route('animals.store'), $this->animalPayload(['type' => 'sapi', 'weight' => 350]));

        $year = (int) now()->year;
        $this->assertDatabaseHas('animals', ['animal_number' => sprintf('QB-%d-001', $year), 'animal_sequence' => 1]);
        $this->assertDatabaseHas('animals', ['animal_number' => sprintf('QB-%d-002', $year), 'animal_sequence' => 2]);
    }

    public function test_sequence_resets_for_a_new_year(): void
    {
        $service = app(AnimalService::class);

        $this->travelTo(now()->setDate(2026, 5, 1));
        $service->create($this->animalPayload(['mosque_id' => $this->mosque->id]));
        $service->create($this->animalPayload(['mosque_id' => $this->mosque->id]));

        $this->travelTo(now()->setDate(2027, 5, 1));
        $fresh = $service->create($this->animalPayload(['mosque_id' => $this->mosque->id]));

        $this->assertSame('QB-2027-001', $fresh->animal_number);
        $this->assertSame(1, $fresh->animal_sequence);
        $this->assertSame(2027, $fresh->animal_year);
        $this->assertDatabaseHas('animals', ['animal_number' => 'QB-2026-002']);
    }

    public function test_animal_numbers_are_unique_per_mosque_and_year(): void
    {
        $otherMosque = Mosque::query()->create(['name' => 'Masjid Kedua', 'slug' => 'masjid-kedua', 'is_active' => true]);
        $service = app(AnimalService::class);

        $mine = $service->create($this->animalPayload(['mosque_id' => $this->mosque->id]));
        $theirs = $service->create($this->animalPayload(['mosque_id' => $otherMosque->id]));

        $this->assertSame($mine->animal_number, $theirs->animal_number);
        $this->assertNotSame($mine->mosque_id, $theirs->mosque_id);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Animal::query()->create($this->animalPayload([
            'mosque_id' => $this->mosque->id,
            'qr_token' => (string) Str::uuid(),
            'animal_year' => $mine->animal_year,
            'animal_sequence' => $mine->animal_sequence,
            'animal_number' => $mine->animal_number,
        ]));
    }

    public function test_animal_number_is_shown_instead_of_id(): void
    {
        $this->actingAs($this->admin)->post(route('animals.store'), $this->animalPayload());
        $animal = Animal::query()->firstOrFail();

        $this->actingAs($this->admin)->get(route('animals.show', $animal))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Animals/Show')
                ->where('animal.animal_number', $animal->animal_number)
                ->where('animal.display_number', $animal->animal_number)
            );

        $this->actingAs($this->admin)->get(route('animals.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('animals.data.0.display_number', $animal->animal_number)
            );
    }

    // ==========================================
    // Relasi dua arah: hewan -> peserta
    // ==========================================

    public function test_participant_can_be_added_from_animal_page(): void
    {
        $animal = $this->makeAnimal(['type' => 'sapi', 'weight' => 350]);

        $this->actingAs($this->admin)->post(route('participants.store'), [
            'animal_id' => $animal->id,
            'name' => 'Peserta Dari Hewan',
            'phone' => '081200000001',
            'amount_due' => 3000000,
            'amount_paid' => 0,
            'payment_status' => 'unpaid',
        ])->assertRedirect();

        $this->assertDatabaseHas('participants', [
            'animal_id' => $animal->id,
            'name' => 'Peserta Dari Hewan',
            'slot_number' => 1,
            'mosque_id' => $this->mosque->id,
        ]);

        $this->actingAs($this->admin)->get(route('animals.show', $animal))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('animal.participants', 1)
                ->where('animal.participants.0.name', 'Peserta Dari Hewan')
            );
    }

    public function test_participant_can_be_moved_to_another_animal_and_slot_is_reassigned(): void
    {
        $first = $this->makeAnimal(['type' => 'sapi', 'weight' => 350]);
        $second = $this->makeAnimal(['type' => 'sapi', 'weight' => 360]);

        $this->actingAs($this->admin)->post(route('participants.store'), [
            'animal_id' => $first->id, 'name' => 'Pindah Hewan', 'phone' => '081200000002',
        ])->assertRedirect();

        $participant = Participant::query()->firstOrFail();

        $this->actingAs($this->admin)->put(route('participants.update', $participant), [
            'animal_id' => $second->id, 'name' => 'Pindah Hewan', 'phone' => '081200000002',
        ])->assertRedirect();

        $this->assertSame($second->id, $participant->fresh()->animal_id);
        $this->assertSame(1, $participant->fresh()->slot_number);
        $this->assertSame('available', $first->fresh()->status);
    }

    public function test_participant_can_be_removed_from_animal_page(): void
    {
        $animal = $this->makeAnimal();
        $participant = Participant::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'name' => 'Akan Dihapus',
            'phone' => '081200000003',
        ]);

        $this->actingAs($this->admin)->delete(route('participants.destroy', $participant))->assertRedirect();

        $this->assertModelMissing($participant);
        $this->actingAs($this->admin)->get(route('animals.show', $animal))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('animal.participants', 0));
    }

    // ==========================================
    // Kapasitas 1:7 tetap terjaga
    // ==========================================

    public function test_cow_capacity_is_limited_to_seven_participants(): void
    {
        $cow = $this->makeAnimal(['type' => 'sapi', 'weight' => 350]);

        for ($i = 1; $i <= 7; $i++) {
            $this->actingAs($this->admin)->post(route('participants.store'), [
                'animal_id' => $cow->id, 'name' => "Peserta {$i}", 'phone' => "08120000010{$i}",
            ])->assertRedirect();
        }

        $this->assertSame(7, $cow->participants()->count());
        $this->assertSame('assigned', $cow->fresh()->status);

        $this->actingAs($this->admin)->post(route('participants.store'), [
            'animal_id' => $cow->id, 'name' => 'Peserta ke-8', 'phone' => '081200000118',
        ])->assertStatus(422);

        $this->assertSame(7, $cow->participants()->count());
    }

    public function test_goat_only_accepts_a_single_participant(): void
    {
        $goat = $this->makeAnimal(['type' => 'kambing']);

        $this->actingAs($this->admin)->post(route('participants.store'), [
            'animal_id' => $goat->id, 'name' => 'Peserta Kambing', 'phone' => '081200000004',
        ])->assertRedirect();

        $this->actingAs($this->admin)->post(route('participants.store'), [
            'animal_id' => $goat->id, 'name' => 'Peserta Kedua', 'phone' => '081200000005',
        ])->assertStatus(422);

        $this->assertSame(1, $goat->participants()->count());
    }

    public function test_full_cow_rejects_moving_a_participant_into_it(): void
    {
        $full = $this->makeAnimal(['type' => 'sapi', 'weight' => 350]);
        $target = $this->makeAnimal(['type' => 'sapi', 'weight' => 360]);

        for ($i = 1; $i <= 7; $i++) {
            Participant::query()->create([
                'mosque_id' => $this->mosque->id,
                'animal_id' => $target->id,
                'name' => "Penuh {$i}",
                'phone' => "08120000020{$i}",
                'slot_number' => $i,
            ]);
        }

        $participant = Participant::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $full->id,
            'name' => 'Tidak Muat',
            'phone' => '081200000006',
            'slot_number' => 1,
        ]);

        $this->actingAs($this->admin)->put(route('participants.update', $participant), [
            'animal_id' => $target->id, 'name' => 'Tidak Muat', 'phone' => '081200000006',
        ])->assertStatus(422);

        $this->assertSame($full->id, $participant->fresh()->animal_id);
    }

    public function test_slot_is_reused_after_a_middle_participant_is_removed(): void
    {
        $cow = $this->makeAnimal(['type' => 'sapi', 'weight' => 350]);

        foreach (['Satu', 'Dua', 'Tiga'] as $name) {
            $this->actingAs($this->admin)->post(route('participants.store'), [
                'animal_id' => $cow->id, 'name' => $name, 'phone' => '08120000030'.strlen($name),
            ])->assertRedirect();
        }

        $middle = Participant::query()->where('name', 'Dua')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('participants.destroy', $middle))->assertRedirect();

        $this->actingAs($this->admin)->post(route('participants.store'), [
            'animal_id' => $cow->id, 'name' => 'Pengganti', 'phone' => '081200000399',
        ])->assertRedirect();

        // Slot 2 was freed by the delete and must be reused, not collided with slot 3.
        $this->assertSame(2, Participant::query()->where('name', 'Pengganti')->value('slot_number'));
        $this->assertSame(3, Participant::query()->where('name', 'Tiga')->value('slot_number'));
    }

    // ==========================================
    // Tenant scope
    // ==========================================

    public function test_participant_cannot_be_attached_to_another_mosque_animal(): void
    {
        $otherMosque = Mosque::query()->create(['name' => 'Masjid Lain', 'slug' => 'masjid-lain', 'is_active' => true]);
        $foreignAnimal = Animal::query()->create([
            'mosque_id' => $otherMosque->id,
            'type' => 'kambing', 'weight' => 30, 'price' => 3000000,
            'supplier' => 'Luar', 'location' => 'Luar', 'slaughter_type' => 'onsite',
            'status' => 'available', 'qr_token' => (string) Str::uuid(),
        ]);

        $this->actingAs($this->admin)->post(route('participants.store'), [
            'animal_id' => $foreignAnimal->id, 'name' => 'Silang Masjid', 'phone' => '081200000007',
        ])->assertStatus(422);

        $this->assertDatabaseMissing('participants', ['name' => 'Silang Masjid']);
    }

    public function test_participant_of_another_mosque_is_not_viewable(): void
    {
        $otherMosque = Mosque::query()->create(['name' => 'Masjid Ketiga', 'slug' => 'masjid-ketiga', 'is_active' => true]);
        $foreignAnimal = Animal::query()->create([
            'mosque_id' => $otherMosque->id,
            'type' => 'kambing', 'weight' => 30, 'price' => 3000000,
            'supplier' => 'Luar', 'location' => 'Luar', 'slaughter_type' => 'onsite',
            'status' => 'available', 'qr_token' => (string) Str::uuid(),
        ]);
        $foreignParticipant = Participant::query()->create([
            'mosque_id' => $otherMosque->id,
            'animal_id' => $foreignAnimal->id,
            'name' => 'Peserta Masjid Lain',
            'phone' => '081200000008',
        ]);

        $this->actingAs($this->admin)->get(route('participants.show', $foreignParticipant))->assertNotFound();
        $this->actingAs($this->admin)->delete(route('participants.destroy', $foreignParticipant))->assertNotFound();
    }

    public function test_participant_page_lists_animal_number_for_the_relation(): void
    {
        $animal = $this->makeAnimal();
        $participant = Participant::query()->create([
            'mosque_id' => $this->mosque->id,
            'animal_id' => $animal->id,
            'name' => 'Peserta Nomor',
            'phone' => '081200000009',
        ]);

        $this->actingAs($this->admin)->get(route('participants.show', $participant))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Participants/Show')
                ->has('animals', 1)
                ->where('animals.0.display_number', $animal->animal_number)
            );
    }
}
