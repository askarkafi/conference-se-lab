<?php

use App\Modules\Decision\PublishDecision;
use App\Modules\Notification\DeliverNotice;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || config('database.connections.mysql.host') !== '127.0.0.1'
    || config('database.connections.mysql.database') !== 't041_slice_test') {
    throw new RuntimeException('Run the driver against the dedicated local fixture.');
}

$command = $argv[1];
$case = (int) ($argv[2] ?? 100);
if (isset($argv[3])) {
    $deadline = microtime(true) + 60;
    while (! is_file($argv[3])) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Start barrier timed out');
        }
        usleep(10000);
        clearstatcache(true, $argv[3]);
    }
}
$publisher = $app->make(PublishDecision::class);

switch ($command) {
    case 'inspect':
        $decision = DB::table('decisions')->where('id', $case)->first();
        $notice = DB::table('notices')->where('decision_id', $case)->first();
        echo json_encode([
            'published' => $decision->published_at !== null,
            'reason' => $decision->internal_reason,
            'published_audit' => DB::table('audit_events')->where('submission_id', $case)->where('action', 'decision_published')->count(),
            'invalidated_audit' => DB::table('audit_events')->where('submission_id', $case)->where('action', 'review_invalidated')->count(),
            'notices' => DB::table('notices')->where('decision_id', $case)->count(),
            'jobs' => DB::table('jobs')->count(),
            'failed' => DB::table('failed_jobs')->count(),
            'attempts' => $notice?->attempts,
            'captured' => $notice ? DB::table('captured_deliveries')->where('notice_id', $notice->id)->count() : 0,
            'file' => DB::table('submissions')->where('id', $case)->value('private_path'),
        ], JSON_THROW_ON_ERROR);
        break;
    case 'rollback':
        $sentinel = new RuntimeException('Test rollback after all writes');
        try {
            DB::transaction(function () use ($publisher, $case, $sentinel): void {
                if ($publisher->publish(1, 10, $case) !== 'published' || DB::table('jobs')->count() !== 1) {
                    throw new RuntimeException('Expected publication and job inside transaction');
                }
                throw $sentinel;
            });
        } catch (RuntimeException $exception) {
            if ($exception !== $sentinel) {
                throw $exception;
            }
        }
        break;
    case 'publish':
        echo $publisher->publish(1, 10, $case);
        break;
    case 'invalidate':
        $publisher->invalidate(1, 10, $case, $case * 10 + 1);
        echo 'invalidated';
        break;
    case 'retry':
        DB::table('notices')->where('decision_id', $case)->update(['fail_first' => true]);
        break;
    case 'duplicate':
        $id = DB::table('notices')->where('decision_id', $case)->value('id');
        Queue::connection('database')->push(new DeliverNotice((int) $id), '', 'notifications');
        break;
    case 'constraints':
        $violations = [];
        $rows = [
            'notices' => ['decision_id' => 100, 'recipient_id' => 2],
            'reviews' => ['conference_id' => 20, 'submission_id' => 100, 'reviewer_id' => 7],
        ];
        foreach ($rows as $table => $row) {
            try {
                DB::transaction(function () use ($table, $row): void {
                    DB::table($table)->insert($row);
                    throw new RuntimeException("Expected a constraint violation for $table");
                });
            } catch (QueryException $error) {
                $violations[] = $error->errorInfo[1];
            }
        }
        echo implode(',', $violations);
        break;
    case 'revoke':
        DB::table('memberships')->where('conference_id', 10)->where('user_id', 3)->delete();
        break;
    default:
        throw new RuntimeException('Unknown test action.');
}
