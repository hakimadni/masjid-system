<?php

use App\Http\Controllers\Public\FollowController;
use App\Http\Controllers\Public\PortalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Portal Routes
|--------------------------------------------------------------------------
|
| Routes accessible without authentication for jamaah and public visitors.
|
*/

Route::prefix('social')->group(function () {
    Route::get('/feed', [FollowController::class, 'feed'])->name('public.social.feed');
    Route::get('/explore', [FollowController::class, 'explore'])->name('public.social.explore');
});

Route::get('/portal', [PortalController::class, 'home'])->name('public.home');
Route::get('/profil', [PortalController::class, 'profile'])->name('public.profile');
Route::get('/jadwal', [PortalController::class, 'schedule'])->name('public.schedule');
Route::get('/kajian', [PortalController::class, 'events'])->name('public.events');
Route::get('/pengumuman', [PortalController::class, 'announcements'])->name('public.announcements');
Route::get('/donasi', [PortalController::class, 'donation'])->name('public.donation');
Route::get('/laporan-keuangan', [PortalController::class, 'financeReport'])->name('public.finance-report');
Route::get('/kontak', [PortalController::class, 'contact'])->name('public.contact');

Route::get('/tv', function (Request $request) {
    return redirect()->to('/jadwal-shalat' . ($request->getQueryString() ? '?' . $request->getQueryString() : ''), 301);
})->name('public.tv');

Route::get('/tv/data', function (Request $request) {
    return redirect()->to('/jadwal-shalat/data' . ($request->getQueryString() ? '?' . $request->getQueryString() : ''), 301);
})->name('public.tv.data');

