<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use App\Models\Mosque;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TvDisplaySettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_from_tv_display_settings(): void
    {
        $response = $this->get(route('admin.tv-display.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authorized_admin_can_view_tv_display_settings(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)->get(route('admin.tv-display.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/TvDisplay/Index')
            ->has('settings')
            ->has('slides')
        );
    }

    public function test_admin_can_update_tv_display_settings_and_merge_without_wiping_other_settings(): void
    {
        $user = $this->adminUser();
        $mosque = Mosque::findOrFail($user->mosque_id);
        
        $mosque->update([
            'settings' => [
                'other_setting_key' => 'keep_this_value',
                'tv' => [
                    'custom_tv_unrelated' => 'tv_val',
                ],
            ],
        ]);

        $response = $this->actingAs($user)->patch(route('admin.tv-display.update'), [
            'adzan_seconds' => 120,
            'iqomah_minutes' => [
                'subuh' => 15,
                'dzuhur' => 10,
                'ashar' => 10,
                'maghrib' => 7,
                'isya' => 10,
            ],
            'sholat_minutes' => 12,
            'running_text_auto' => false,
            'running_text' => 'Custom announcements running text here',
            'slide_interval_seconds' => 15,
            'info_slides' => [
                'events' => true,
                'finance' => false,
                'officers' => true,
            ],
            'jumat_mode' => true,
            'jumat_minutes' => 60,
            'sound_enabled' => false,
            'prebeep_seconds' => 300,
            'beep_volume' => 0.5,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $mosque->refresh();
        $this->assertEquals('keep_this_value', $mosque->settings['other_setting_key']);
        $this->assertEquals('tv_val', $mosque->settings['tv']['custom_tv_unrelated']);
        $this->assertEquals(120, $mosque->settings['tv']['adzan_seconds']);
        $this->assertEquals(15, $mosque->settings['tv']['iqomah_minutes']['subuh']);
        $this->assertEquals('Custom announcements running text here', $mosque->settings['tv']['running_text']);
        $this->assertFalse($mosque->settings['tv']['info_slides']['finance']);
    }

    public function test_admin_can_update_five_new_tv_settings_and_persist_them(): void
    {
        $user = $this->adminUser();
        $mosque = Mosque::findOrFail($user->mosque_id);

        $response = $this->actingAs($user)->patch(route('admin.tv-display.update'), [
            'adzan_seconds' => 180,
            'iqomah_minutes' => [
                'subuh' => 10,
                'dzuhur' => 10,
                'ashar' => 10,
                'maghrib' => 7,
                'isya' => 10,
            ],
            'sholat_minutes' => 10,
            'slide_interval_seconds' => 10,
            'jumat_mode' => false,
            'jumat_minutes' => 75,
            'sound_enabled' => true,
            'prebeep_seconds' => 120,
            'beep_volume' => 0.8,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $mosque->refresh();
        $this->assertFalse($mosque->settings['tv']['jumat_mode']);
        $this->assertEquals(75, $mosque->settings['tv']['jumat_minutes']);
        $this->assertTrue($mosque->settings['tv']['sound_enabled']);
        $this->assertEquals(120, $mosque->settings['tv']['prebeep_seconds']);
        $this->assertEquals(0.8, $mosque->settings['tv']['beep_volume']);
    }

    public function test_tv_settings_out_of_range_validation(): void
    {
        $user = $this->adminUser();

        $invalidPayloads = [
            ['jumat_minutes' => 5],
            ['jumat_minutes' => 200],
            ['prebeep_seconds' => -1],
            ['prebeep_seconds' => 2001],
            ['beep_volume' => 1.5],
            ['beep_volume' => -0.1],
        ];

        foreach ($invalidPayloads as $invalid) {
            $base = [
                'adzan_seconds' => 180,
                'iqomah_minutes' => ['subuh' => 10, 'dzuhur' => 10, 'ashar' => 10, 'maghrib' => 7, 'isya' => 10],
                'sholat_minutes' => 10,
                'slide_interval_seconds' => 10,
                'jumat_mode' => true,
                'jumat_minutes' => 60,
                'sound_enabled' => false,
                'prebeep_seconds' => 300,
                'beep_volume' => 0.5,
            ];
            $payload = array_merge($base, $invalid);

            $response = $this->actingAs($user)->patch(route('admin.tv-display.update'), $payload);
            $response->assertSessionHasErrors(array_keys($invalid));
        }
    }

    public function test_running_text_auto_toggle_stores_null(): void
    {
        $user = $this->adminUser();
        $mosque = Mosque::findOrFail($user->mosque_id);

        $response = $this->actingAs($user)->patch(route('admin.tv-display.update'), [
            'adzan_seconds' => 180,
            'iqomah_minutes' => [
                'subuh' => 10,
                'dzuhur' => 10,
                'ashar' => 10,
                'maghrib' => 7,
                'isya' => 10,
            ],
            'sholat_minutes' => 10,
            'running_text_auto' => true,
            'running_text' => 'Ignored text',
            'slide_interval_seconds' => 10,
            'info_slides' => [
                'events' => true,
                'finance' => true,
                'officers' => true,
            ],
            'jumat_mode' => true,
            'jumat_minutes' => 60,
            'sound_enabled' => false,
            'prebeep_seconds' => 300,
            'beep_volume' => 0.5,
        ]);

        $response->assertSessionHasNoErrors();
        $mosque->refresh();
        $this->assertNull($mosque->settings['tv']['running_text']);
    }

    public function test_admin_can_upload_slide_image(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();

        $file = UploadedFile::fake()->image('slide1.jpg', 1200, 800);

        $response = $this->actingAs($user)->post(route('admin.tv-display.slides.store'), [
            'title' => 'Welcome Slide',
            'image' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('media', [
            'mosque_id' => $user->mosque_id,
            'title' => 'Welcome Slide',
            'type' => 'image',
            'is_active' => true,
        ]);

        $media = Media::query()->where('mosque_id', $user->mosque_id)->first();
        Storage::disk('public')->assertExists(str_replace('/storage/', '', parse_url($media->url, PHP_URL_PATH)));
    }

    public function test_admin_can_update_and_delete_slide(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();

        $file = UploadedFile::fake()->image('slide2.png');
        $path = $file->store('tv-slides', 'public');

        $media = Media::query()->create([
            'mosque_id' => $user->mosque_id,
            'title' => 'Old Title',
            'type' => 'image',
            'url' => asset('storage/' . $path),
            'is_active' => true,
            'order' => 1,
        ]);

        // Update
        $response = $this->actingAs($user)->patch(route('admin.tv-display.slides.update', $media->id), [
            'title' => 'New Title',
            'is_active' => false,
            'order' => 5,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('media', [
            'id' => $media->id,
            'title' => 'New Title',
            'is_active' => false,
            'order' => 5,
        ]);

        // Delete
        $response = $this->actingAs($user)->delete(route('admin.tv-display.slides.destroy', $media->id));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_cross_mosque_media_modification_is_forbidden(): void
    {
        $user1 = $this->adminUser();
        
        $mosque2 = Mosque::create([
            'name' => 'Mosque Dua',
            'slug' => 'mosque-dua',
            'is_active' => true,
        ]);
        $user2 = User::factory()->create(['mosque_id' => $mosque2->id]);
        $roleId = Role::query()->where('slug', 'admin')->value('id');
        $user2->roles()->sync([$roleId]);

        $media = Media::query()->create([
            'mosque_id' => $mosque2->id,
            'title' => 'Mosque 2 Slide',
            'type' => 'image',
            'url' => asset('storage/tv-slides/test.png'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($user1)->patch(route('admin.tv-display.slides.update', $media->id), [
            'title' => 'Hacked Title',
        ]);

        $response->assertForbidden();
    }

    public function test_admin_can_upload_preserve_and_delete_spotlight_photos(): void
    {
        Storage::fake('public');
        $user = $this->adminUser();
        $mosque = Mosque::findOrFail($user->mosque_id);

        // Upload Kajian Speaker photo
        $speakerFile = UploadedFile::fake()->image('ustadz.jpg', 600, 800);
        $this->actingAs($user)->post(route('admin.tv-display.spotlight-photo.store'), [
            'slot' => 'kajian_speaker',
            'image' => $speakerFile,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $mosque->refresh();
        $speakerUrl = $mosque->settings['tv']['kajian_spotlight']['speaker_photo_url'] ?? null;
        $this->assertNotEmpty($speakerUrl);
        $storedPath = ltrim(str_replace('/storage/', '', parse_url($speakerUrl, PHP_URL_PATH)), '/');
        Storage::disk('public')->assertExists($storedPath);

        // Updating general TV settings + spotlight texts MUST preserve uploaded photo URL
        $this->actingAs($user)->patch(route('admin.tv-display.update'), [
            'adzan_seconds' => 180,
            'iqomah_minutes' => ['subuh' => 10, 'dzuhur' => 10, 'ashar' => 10, 'maghrib' => 7, 'isya' => 10],
            'sholat_minutes' => 10,
            'slide_interval_seconds' => 10,
            'jumat_mode' => true,
            'jumat_minutes' => 60,
            'sound_enabled' => false,
            'prebeep_seconds' => 300,
            'beep_volume' => 0.5,
            'kajian_spotlight' => [
                'title' => 'Kajian Tauhid',
                'speaker_name' => 'Ust. Ahmad',
                'speaker_role' => 'Pemateri',
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $mosque->refresh();
        $this->assertSame($speakerUrl, $mosque->settings['tv']['kajian_spotlight']['speaker_photo_url']);
        $this->assertSame('Kajian Tauhid', $mosque->settings['tv']['kajian_spotlight']['title']);

        // Delete photo slot removes file & nulls URL
        $this->actingAs($user)->delete(route('admin.tv-display.spotlight-photo.destroy', 'kajian_speaker'))
            ->assertRedirect()->assertSessionHasNoErrors();

        $mosque->refresh();
        $this->assertNull($mosque->settings['tv']['kajian_spotlight']['speaker_photo_url']);
        Storage::disk('public')->assertMissing($storedPath);
    }

    private function adminUser(): User
    {
        $mosque = Mosque::query()->where('slug', 'default-masjid')->first() ?? Mosque::create([
            'name' => 'Default Mosque',
            'slug' => 'default-masjid',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['mosque_id' => $mosque->id]);
        $roleId = Role::query()->where('slug', 'admin')->value('id');
        $user->roles()->sync([$roleId]);

        return $user;
    }
}
