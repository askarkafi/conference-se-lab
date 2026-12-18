<?php

use App\Modules\Conference\Http\WorkspaceController;
use App\Modules\Conference\Http\ConferenceController;
use App\Modules\Identity\Http\EnsureActiveAccount;
use App\Modules\Identity\Http\SessionController;
use App\Modules\Submission\Http\PaperController;
use App\Modules\Review\Http\ReviewController;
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
        Route::get('/reviews', [ReviewController::class, 'inbox'])->name('reviews.inbox');
        Route::prefix('/reviews/{assignment}')->whereNumber('assignment')->group(function (): void {
            Route::get('/', [ReviewController::class, 'show'])->name('reviews.show');
            Route::post('/response', [ReviewController::class, 'respond'])->name('reviews.respond');
            Route::get('/file', [ReviewController::class, 'download'])->name('reviews.file');
            Route::post('/submit', [ReviewController::class, 'submit'])->name('reviews.submit');
            Route::post('/report', [ReviewController::class, 'report'])->name('reviews.report');
        });
        Route::prefix('/events/{conference}/review/{paper}')->whereNumber(['conference', 'paper'])->group(function (): void {
            Route::get('/', [ReviewController::class, 'chair'])->name('reviews.chair');
            Route::post('/grant', [ReviewController::class, 'grant'])->name('reviews.grant');
            Route::post('/assess', [ReviewController::class, 'assess'])->name('reviews.assess');
            Route::post('/invite', [ReviewController::class, 'invite'])->name('reviews.invite');
            Route::post('/identities', [ReviewController::class, 'identities'])->name('reviews.identities');
            Route::post('/revoke', [ReviewController::class, 'revoke'])->name('reviews.revoke');
            Route::post('/{assignment}/resume', [ReviewController::class, 'resume'])->whereNumber('assignment')->name('reviews.resume');
            Route::post('/{assignment}/cancel', [ReviewController::class, 'cancel'])->whereNumber('assignment')->name('reviews.cancel');
        });
        Route::get('/papers', [PaperController::class, 'index'])->name('papers.index');
        Route::prefix('/papers/{paper}')->whereNumber('paper')->group(function (): void {
            Route::get('/', [PaperController::class, 'show'])->name('papers.show');
            Route::post('/versions', [PaperController::class, 'revise'])->name('papers.revise');
            Route::get('/files/{version}', [PaperController::class, 'file'])->whereNumber('version')->name('papers.file');
            Route::post('/withdrawal', [PaperController::class, 'withdraw'])->name('papers.withdraw');
        });
        Route::prefix('/events/{conference}')->whereNumber('conference')->group(function (): void {
            Route::get('/papers', [PaperController::class, 'create'])->name('papers.create');
            Route::post('/papers', [PaperController::class, 'store'])->name('papers.store');
            Route::get('/screening', [PaperController::class, 'queue'])->name('papers.queue');
            Route::get('/screening/{paper}', [PaperController::class, 'screening'])->whereNumber('paper')->name('papers.screening');
            Route::post('/screening/{paper}', [PaperController::class, 'screen'])->whereNumber('paper')->name('papers.screen');
            Route::get('/screening/{paper}/files/{version}', [PaperController::class, 'screeningFile'])
                ->whereNumber(['paper', 'version'])->name('papers.screening.file');
            Route::post('/screening/{paper}/inspect', [PaperController::class, 'inspect'])->whereNumber('paper')->name('papers.inspect');
        });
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
