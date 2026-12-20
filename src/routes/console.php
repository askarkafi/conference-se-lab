<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// A deployment operator provisions explicit, scoped authority under the owner's documented approval.
\Illuminate\Support\Facades\Artisan::command('conference:provision-access {actor} {conference} {target} {permission}', function () {
    \Illuminate\Support\Facades\DB::transaction(function () {
        $conference = \App\Modules\Conference\Infrastructure\Conference::lockForUpdate()->findOrFail((int)$this->argument('conference'));
        app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->provision((int)$this->argument('actor'),$conference->id,(int)$this->argument('target'),$this->argument('permission'));
    });
    $this->info('Scoped permission recorded.');
})->purpose('Provision explicitly approved conference authority from the deployment console');

\Illuminate\Support\Facades\Artisan::command('conference:revoke-access {actor} {conference} {target} {permission}', function () {
    \Illuminate\Support\Facades\DB::transaction(function () {
        $conference = \App\Modules\Conference\Infrastructure\Conference::lockForUpdate()->findOrFail((int)$this->argument('conference'));
        app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->revokePermission((int)$this->argument('actor'),$conference->id,(int)$this->argument('target'),$this->argument('permission'));
    });
    $this->info('Scoped permission revoked.');
})->purpose('Revoke explicitly approved conference authority from the deployment console');

\Illuminate\Support\Facades\Artisan::command('privacy:plan {actor} {conference}', function () {
    $entries=app(\App\Modules\Audit\Application\RetentionWorkflow::class)->plan((int)$this->argument('actor'),(int)$this->argument('conference'));
    $this->line(json_encode(['count'=>count($entries),'entries'=>$entries],JSON_THROW_ON_ERROR));
})->purpose('Preview scoped retention removals');

\Illuminate\Support\Facades\Artisan::command('privacy:apply {actor} {conference} {--ledger=}', function () {
    $ledger=$this->option('ledger');
    $replay=$ledger!==null ? file_get_contents($ledger) : null;
    if ($ledger!==null && $replay===false) { throw new \RuntimeException('Cannot read retention ledger'); }
    $path=app(\App\Modules\Audit\Application\RetentionWorkflow::class)->apply((int)$this->argument('actor'),(int)$this->argument('conference'),$replay);
    $this->line($path);
})->purpose('Apply due removals and optionally replay an independently preserved signed deletion ledger');

\Illuminate\Support\Facades\Artisan::command('privacy:policy {actor} {conference} {content_days} {audit_days} {backup_days}', function () {
    app(\App\Modules\Audit\Application\RetentionWorkflow::class)->setPolicy((int)$this->argument('actor'),(int)$this->argument('conference'),(int)$this->argument('content_days'),(int)$this->argument('audit_days'),(int)$this->argument('backup_days'));
    $this->info('Retention policy version recorded');
})->purpose('Record a data-owner-approved retention policy');

\Illuminate\Support\Facades\Artisan::command('privacy:global-audit {actor} {--ledger=}', function () {
    $ledger=$this->option('ledger');
    $replay=$ledger!==null ? file_get_contents($ledger) : null;
    if ($ledger!==null && $replay===false) { throw new \RuntimeException('Cannot read retention ledger'); }
    $this->line(app(\App\Modules\Audit\Application\RetentionWorkflow::class)->applyGlobalAudit((int)$this->argument('actor'),$replay));
})->purpose('Apply default global account audit retention by an authorized deployment operator');
