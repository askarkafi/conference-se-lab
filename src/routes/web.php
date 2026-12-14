<?php

use App\Modules\Conference\Http\WorkspaceController;
use App\Modules\Conference\Http\ConferenceController;
use App\Modules\Identity\Http\EnsureActiveAccount;
use App\Modules\Identity\Http\SessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/fa');
Route::pattern('locale', 'fa|en');

Route::prefix('{locale}')->group(function (): void {
    Route::get('/events/{conference}', [ConferenceController::class, 'showPublic'])
        ->whereNumber('conference')->name('conferences.public');
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [SessionController::class, 'create'])->name('login');
        Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware(['auth', EnsureActiveAccount::class])->group(function (): void {
        Route::get('/', [WorkspaceController::class, 'index'])->name('workspace');
        Route::get('/conferences/{conference}', [WorkspaceController::class, 'show'])->whereNumber('conference')->name('conferences.show');
        Route::get('/conferences/create', [ConferenceController::class, 'create'])->name('conferences.create');
        Route::post('/conferences', [ConferenceController::class, 'store'])->name('conferences.store');
        Route::prefix('/conferences/{conference}')->whereNumber('conference')->group(function (): void {
            Route::get('/edit', [ConferenceController::class, 'edit'])->name('conferences.edit');
            Route::put('/settings', [ConferenceController::class, 'settings'])->name('conferences.settings');
            Route::put('/schedule', [ConferenceController::class, 'schedule'])->name('conferences.schedule');
            Route::post('/tracks', [ConferenceController::class, 'addTrack'])->name('conferences.tracks.add');
            Route::patch('/tracks/{track}', [ConferenceController::class, 'editTrack'])->whereNumber('track')->name('conferences.tracks.edit');
            Route::post('/publication', [ConferenceController::class, 'publish'])->name('conferences.publish');
        });
        Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    });
});
