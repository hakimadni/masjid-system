<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FinanceAccount;
use App\Models\Mosque;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    private function resolveMosque(Request $request): Mosque
    {
        $mosqueId = $request->user()?->mosque_id;

        if ($mosqueId) {
            return Mosque::query()->findOrFail($mosqueId);
        }

        return Mosque::query()->where('is_active', true)->firstOrFail();
    }

    public function index(Request $request): Response
    {
        $mosque = $this->resolveMosque($request);
        $accounts = FinanceAccount::query()
            ->where('mosque_id', $mosque->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Settings/Index', [
            'mosque' => $mosque,
            'accounts' => $accounts,
            'settings' => $mosque->settings ?? [],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $mosque = $this->resolveMosque($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'settings' => ['nullable', 'array'],
            'settings.show_public_report' => ['boolean'],
            'settings.show_donation_page' => ['boolean'],
            'settings.show_events' => ['boolean'],
            'settings.show_announcements' => ['boolean'],
            'settings.show_prayer_schedule' => ['boolean'],
            'settings.show_contact' => ['boolean'],
            'settings.donation_bank_name' => ['nullable', 'string', 'max:100'],
            'settings.donation_account_number' => ['nullable', 'string', 'max:100'],
            'settings.donation_account_holder' => ['nullable', 'string', 'max:150'],
            'settings.donation_qris_url' => ['nullable', 'string', 'max:500'],
        ]);

        $mergedSettings = array_merge(
            is_array($mosque->settings) ? $mosque->settings : [],
            $validated['settings'] ?? []
        );

        $mosque->update([
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'description' => $validated['description'] ?? null,
            'settings' => $mergedSettings,
        ]);

        return back()->with('success', 'Pengaturan masjid berhasil diperbarui.');
    }
}