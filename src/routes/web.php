<?php

use App\Modules\Conference\Http\WorkspaceController;
use App\Modules\Identity\Http\EnsureActiveAccount;
use App\Modules\Identity\Http\SessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/fa');
Route::pattern('locale', 'fa|en');

Route::prefix('{locale}')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [SessionController::class, 'create'])->name('login');
        Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware(['auth', EnsureActiveAccount::class])->group(function (): void {
        Route::get('/', [WorkspaceController::class, 'index'])->name('workspace');
        Route::get('/conferences/{conference}', [WorkspaceController::class, 'show'])->whereNumber('conference')->name('conferences.show');
        Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    });
});
