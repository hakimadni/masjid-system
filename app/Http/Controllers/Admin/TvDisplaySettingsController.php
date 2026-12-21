<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Mosque;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class TvDisplaySettingsController extends Controller
{
    public function index(Request $request): Response
    {
        $mosqueId = $request->user()->mosque_id;
        $mosque = Mosque::findOrFail($mosqueId);
        
        $settings = $mosque->settings ?? [];
        $tvSettings = $settings['tv'] ?? [
            'display_mode' => 'normal',
            'adzan_seconds' => 180,
            'iqomah_minutes' => [
                'subuh' => 10,
                'dzuhur' => 10,
                'ashar' => 10,
                'maghrib' => 7,
                'isya' => 10,
            ],
            'sholat_minutes' => 10,
            'running_text' => null,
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
        ];

        $validModes = ['normal', 'jumat', 'media', 'laporan', 'kajian'];
        $tvSettings['display_mode'] = in_array($tvSettings['display_mode'] ?? null, $validModes, true) ? $tvSettings['display_mode'] : 'normal';
        $tvSettings['adzan_seconds'] = $tvSettings['adzan_seconds'] ?? 180;
        $tvSettings['iqomah_minutes'] = array_merge([
            'subuh' => 10,
            'dzuhur' => 10,
            'ashar' => 10,
            'maghrib' => 7,
            'isya' => 10,
        ], $tvSettings['iqomah_minutes'] ?? []);
        $tvSettings['sholat_minutes'] = $tvSettings['sholat_minutes'] ?? 10;
        $tvSettings['slide_interval_seconds'] = $tvSettings['slide_interval_seconds'] ?? 10;
        $tvSettings['info_slides'] = array_merge([
            'events' => true,
            'finance' => true,
            'officers' => true,
        ], $tvSettings['info_slides'] ?? []);
        $tvSettings['jumat_mode'] = array_key_exists('jumat_mode', $tvSettings) ? (bool) $tvSettings['jumat_mode'] : true;
        $tvSettings['jumat_minutes'] = $tvSettings['jumat_minutes'] ?? 60;
        $tvSettings['sound_enabled'] = array_key_exists('sound_enabled', $tvSettings) ? (bool) $tvSettings['sound_enabled'] : false;
        $tvSettings['prebeep_seconds'] = $tvSettings['prebeep_seconds'] ?? 300;
        $tvSettings['beep_volume'] = $tvSettings['beep_volume'] ?? 0.5;

        $slides = Media::query()
            ->where('mosque_id', $mosqueId)
            ->where('type', 'image')
            ->orderBy('order')
            ->orderBy('created_at')
            ->get();

        return Inertia::render('Admin/TvDisplay/Index', [
            'mosque' => $mosque,
            'settings' => $tvSettings,
            'slides' => $slides->map(fn (Media $slide) => [
                'id' => $slide->id,
                'title' => $slide->title,
                'url' => $slide->url,
                'is_active' => (bool) $slide->is_active,
                'order' => (int) $slide->order,
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $mosqueId = $request->user()->mosque_id;
        $mosque = Mosque::findOrFail($mosqueId);

        $validated = $request->validate([
            'display_mode' => ['sometimes', 'string', 'in:normal,jumat,media,laporan,kajian'],
            'adzan_seconds' => ['required', 'integer', 'min:30', 'max:900'],
            'iqomah_minutes.subuh' => ['required', 'integer', 'min:0', 'max:60'],
            'iqomah_minutes.dzuhur' => ['required', 'integer', 'min:0', 'max:60'],
            'iqomah_minutes.ashar' => ['required', 'integer', 'min:0', 'max:60'],
            'iqomah_minutes.maghrib' => ['required', 'integer', 'min:0', 'max:60'],
            'iqomah_minutes.isya' => ['required', 'integer', 'min:0', 'max:60'],
            'sholat_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'running_text_auto' => ['boolean'],
            'running_text' => ['nullable', 'string', 'max:1000'],
            'slide_interval_seconds' => ['required', 'integer', 'min:5', 'max:120'],
            'info_slides.events' => ['boolean'],
            'info_slides.finance' => ['boolean'],
            'info_slides.officers' => ['boolean'],
            'jumat_mode' => ['boolean'],
            'jumat_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'sound_enabled' => ['boolean'],
            'prebeep_seconds' => ['required', 'integer', 'min:0', 'max:1800'],
            'beep_volume' => ['required', 'numeric', 'min:0', 'max:1'],
        ]);

        $settings = $mosque->settings ?? [];
        $tvSettings = $settings['tv'] ?? [];
        
        $runningText = $request->boolean('running_text_auto') ? null : ($validated['running_text'] ?? null);

        $tvSettings = array_merge($tvSettings, [
            'display_mode' => $validated['display_mode'] ?? ($tvSettings['display_mode'] ?? 'normal'),
            'adzan_seconds' => (int) $validated['adzan_seconds'],
            'iqomah_minutes' => [
                'subuh' => (int) $validated['iqomah_minutes']['subuh'],
                'dzuhur' => (int) $validated['iqomah_minutes']['dzuhur'],
                'ashar' => (int) $validated['iqomah_minutes']['ashar'],
                'maghrib' => (int) $validated['iqomah_minutes']['maghrib'],
                'isya' => (int) $validated['iqomah_minutes']['isya'],
            ],
            'sholat_minutes' => (int) $validated['sholat_minutes'],
            'running_text' => $runningText,
            'slide_interval_seconds' => (int) $validated['slide_interval_seconds'],
            'info_slides' => [
                'events' => (bool) ($validated['info_slides']['events'] ?? true),
                'finance' => (bool) ($validated['info_slides']['finance'] ?? true),
                'officers' => (bool) ($validated['info_slides']['officers'] ?? true),
            ],
            'jumat_mode' => array_key_exists('jumat_mode', $validated) ? (bool) $validated['jumat_mode'] : true,
            'jumat_minutes' => (int) $validated['jumat_minutes'],
            'sound_enabled' => array_key_exists('sound_enabled', $validated) ? (bool) $validated['sound_enabled'] : false,
            'prebeep_seconds' => (int) $validated['prebeep_seconds'],
            'beep_volume' => (float) $validated['beep_volume'],
        ]);

        $settings['tv'] = $tvSettings;
        $mosque->update(['settings' => $settings]);

        return back()->with('success', 'Pengaturan Layar TV berhasil diperbarui.');
    }

    public function storeSlide(Request $request): RedirectResponse
    {
        $mosqueId = $request->user()->mosque_id;

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $path = $request->file('image')->store('tv-slides', 'public');
        $url = asset('storage/' . $path);

        $maxOrder = Media::query()
            ->where('mosque_id', $mosqueId)
            ->where('type', 'image')
            ->max('order') ?? 0;

        Media::query()->create([
            'mosque_id' => $mosqueId,
            'title' => $validated['title'] ?? $request->file('image')->getClientOriginalName(),
            'type' => 'image',
            'url' => $url,
            'is_active' => true,
            'order' => $maxOrder + 1,
        ]);

        return back()->with('success', 'Slide berhasil diunggah.');
    }

    public function updateSlide(Request $request, Media $media): RedirectResponse
    {
        abort_unless($media->mosque_id === $request->user()->mosque_id, 403);

        $validated = $request->validate([
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'order' => ['sometimes', 'integer'],
        ]);

        $media->update($validated);

        return back()->with('success', 'Slide berhasil diperbarui.');
    }

    public function destroySlide(Request $request, Media $media): RedirectResponse
    {
        abort_unless($media->mosque_id === $request->user()->mosque_id, 403);

        if ($media->url) {
            $parsed = parse_url($media->url, PHP_URL_PATH);
            if ($parsed && str_starts_with($parsed, '/storage/')) {
                $relativePath = substr($parsed, strlen('/storage/'));
                Storage::disk('public')->delete($relativePath);
            }
        }

        $media->delete();

        return back()->with('success', 'Slide berhasil dihapus.');
    }
}
