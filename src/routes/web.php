<?php

use App\Modules\Attendance\Http\AttendanceController;
use App\Modules\Publication\Http\PublicationController;
use App\Modules\Conference\Http\WorkspaceController;
use App\Modules\Conference\Http\ConferenceController;
use App\Modules\Registration\Http\RegistrationController;
use App\Modules\Program\Http\ProgramController;
use App\Modules\Conference\Http\AccessController;
use App\Modules\Audit\Http\AuditController;
use App\Modules\Identity\Http\EnsureActiveAccount;
use App\Modules\Identity\Http\SessionController;
use App\Modules\Identity\Http\RecoveryController;
use App\Modules\Submission\Http\PaperController;
use App\Modules\Review\Http\ReviewController;
use App\Modules\Review\Http\ResponseController;
use App\Modules\Decision\Http\DecisionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/fa');
Route::pattern('locale', 'fa|en');

Route::prefix('{locale}')->group(function (): void {
    Route::get('/events/{conference}', [ConferenceController::class, 'showPublic'])
        ->whereNumber('conference')->name('conferences.public');
    Route::get('/events/{conference}/program',[ProgramController::class,'publicProgram'])->whereNumber('conference')->name('program.public');
    Route::middleware('guest')->group(function (): void {
        Route::get('/recovery', [RecoveryController::class, 'show'])->name('recovery.show');
        Route::post('/recovery', [RecoveryController::class, 'request'])->middleware('throttle:5,1')->name('recovery.request');
        Route::post('/recovery/reset', [RecoveryController::class, 'reset'])->middleware('throttle:5,1')->name('recovery.reset');
        Route::get('/login', [SessionController::class, 'create'])->name('login');
        Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
    });

    Route::middleware(['auth', EnsureActiveAccount::class])->group(function (): void {
        Route::get('/events/{conference}/responses/{paper}',[ResponseController::class,'show'])->whereNumber(['conference','paper'])->name('responses.show');
        Route::post('/events/{conference}/responses/{paper}/{publication}',[ResponseController::class,'respond'])->whereNumber(['conference','paper','publication'])->name('responses.respond');
        Route::post('/events/{conference}/decision/{paper}/comments/{assignment}',[ResponseController::class,'release'])->whereNumber(['conference','paper','assignment'])->name('responses.release');
        Route::post('/conferences/{conference}/access/reviewer',[ReviewController::class,'administerReviewer'])->whereNumber('conference')->name('conferences.reviewer.grant');
        Route::post('/conferences/{conference}/access/reviewer/{reviewer}/revoke',[ReviewController::class,'revokeReviewer'])->whereNumber(['conference','reviewer'])->name('conferences.reviewer.revoke');
        Route::prefix('/conferences/{conference}/program')->whereNumber('conference')->group(function (): void {
            Route::get('/',[ProgramController::class,'index'])->name('program.workspace');
            Route::post('/venues',[ProgramController::class,'venue'])->name('program.venue');
            Route::post('/sessions',[ProgramController::class,'session'])->name('program.session');
            Route::put('/sessions/{session}',[ProgramController::class,'session'])->whereNumber('session')->name('program.session.update');
            Route::delete('/sessions/{session}',[ProgramController::class,'removeSession'])->whereNumber('session')->name('program.session.remove');
            Route::post('/sessions/{session}/presentations',[ProgramController::class,'assign'])->whereNumber('session')->name('program.assign');
            Route::delete('/presentations/{presentation}',[ProgramController::class,'removePresentation'])->whereNumber('presentation')->name('program.presentation.remove');
            Route::post('/publication',[ProgramController::class,'publish'])->name('program.publish');
            Route::post('/publications/{publication}/notices/retry',[ProgramController::class,'retryNotices'])->whereNumber('publication')->name('program.notices.retry');
        });
        Route::get('/conferences/{conference}/registration-settings',[RegistrationController::class,'settings'])->whereNumber('conference')->name('registration.settings');
        Route::post('/conferences/{conference}/registration-settings',[RegistrationController::class,'save'])->whereNumber('conference')->name('registration.settings.save');
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/publication', [PublicationController::class, 'index'])->name('publication.index');
        Route::prefix('/conferences/{conference}')->whereNumber('conference')->group(function (): void {
            Route::get('/attendance', [AttendanceController::class, 'desk'])->name('attendance.desk');
            Route::post('/attendance/{registration}/check-in', [AttendanceController::class, 'checkIn'])
                ->whereNumber('registration')->name('attendance.checkin');
            Route::post('/attendance/{registration}/issue', [AttendanceController::class, 'issue'])
                ->whereNumber('registration')->name('attendance.issue');
            Route::get('/certificates/{reference}', [AttendanceController::class, 'certificate'])
                ->whereUuid('reference')->name('attendance.certificate');
            Route::post('/certificates/{reference}/revoke', [AttendanceController::class, 'revoke'])
                ->whereUuid('reference')->name('attendance.revoke');
            Route::get('/publication', [PublicationController::class, 'preview'])->name('publication.preview');
            Route::post('/publication/export', [PublicationController::class, 'export'])->name('publication.export');
            Route::post('/papers/{paper}/consent/{version}', [PublicationController::class, 'consent'])
                ->whereNumber(['paper', 'version'])->name('publication.consent');
        });

        Route::get('/finance',[RegistrationController::class,'financialConferences'])->name('registration.finance.index');
        Route::get('/conferences/{conference}/finance',[RegistrationController::class,'finance'])->whereNumber('conference')->name('registration.finance');
        Route::get('/events/{conference}/registration',[RegistrationController::class,'index'])->whereNumber('conference')->name('registration.index');
        Route::post('/events/{conference}/registration',[RegistrationController::class,'register'])->whereNumber('conference')->name('registration.register');
        Route::post('/events/{conference}/registration/{registration}/simulate',[RegistrationController::class,'simulate'])->whereNumber(['conference','registration'])->name('registration.simulate');
        Route::post('/events/{conference}/registration/{registration}/cancel',[RegistrationController::class,'cancel'])->whereNumber(['conference','registration'])->name('registration.cancel');
        Route::get('/conferences/{conference}/audit',[AuditController::class,'show'])->whereNumber('conference')->name('conferences.audit');
        Route::post('/conferences/{conference}/audit/export',[AuditController::class,'export'])->whereNumber('conference')->name('conferences.audit.export');
        Route::get('/conferences/{conference}/access',[AccessController::class,'show'])->whereNumber('conference')->name('conferences.access');
        Route::post('/conferences/{conference}/access',[AccessController::class,'change'])->whereNumber('conference')->name('conferences.access.change');
        Route::get('/notifications',[DecisionController::class,'inbox'])->name('decisions.inbox');
        Route::get('/events/{conference}/result/{paper}',[DecisionController::class,'author'])->whereNumber(['conference','paper'])->name('decisions.author');
        Route::prefix('/events/{conference}/decision/{paper}')->whereNumber(['conference','paper'])->group(function (): void {
            Route::get('/',[DecisionController::class,'chair'])->name('decisions.chair');
            Route::post('/record',[DecisionController::class,'record'])->name('decisions.record');
            Route::post('/publish',[DecisionController::class,'publish'])->name('decisions.publish');
            Route::post('/correct',[DecisionController::class,'correct'])->name('decisions.correct');
            Route::post('/retry',[DecisionController::class,'retry'])->name('decisions.retry');
        });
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
            Route::post('/final',[PaperController::class,'finalUpload'])->name('papers.final');
            Route::get('/final/{version}',[PaperController::class,'finalFile'])->whereNumber('version')->name('papers.final.file');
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
