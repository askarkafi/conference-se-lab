<?php

use App\Http\Controllers\SliceController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'login')->name('login');
    Route::post('/login', [SliceController::class, 'login'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', [SliceController::class, 'index'])->name('cases.index');
    Route::post('/logout', [SliceController::class, 'logout'])->name('logout');
    Route::prefix('/conferences/{conference}/submissions/{submission}')
        ->where(['conference' => '[0-9]+', 'submission' => '[0-9]+'])->group(function (): void {
            Route::get('/', [SliceController::class, 'show'])->name('cases.show');
            Route::get('/summary', [SliceController::class, 'json'])->name('cases.summary');
            Route::get('/file', [SliceController::class, 'file'])->name('cases.file');
            Route::post('/file', [SliceController::class, 'upload'])->name('cases.upload');
            Route::post('/publish', [SliceController::class, 'publish'])->name('cases.publish');
            Route::post('/reviews/{review}/invalidate', [SliceController::class, 'invalidate'])
                ->whereNumber('review')->name('cases.invalidate');
        });
});
