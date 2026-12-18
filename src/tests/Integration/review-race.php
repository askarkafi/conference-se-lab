<?php

// Run only on the dedicated disposable MariaDB test schema.
putenv('APP_ENV=testing');
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Review\Application\ReviewWorkflow;
use App\Modules\Submission\Application\PaperWorkflow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

$connection = DB::connection();
if ($connection->getDatabaseName() !== 'conferencese_test' ||
    ! in_array($connection->getConfig('host'), ['localhost', '127.0.0.1'], true) ||
    ! str_contains((string) $connection->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION), 'MariaDB')) {
    throw new LogicException('Expected dedicated local MariaDB test schema.');
}
Carbon::setTestNow(Carbon::parse('2027-01-02T05:30:00Z'));
\Illuminate\Support\Facades\Storage::fake('papers');
$workflow = app(ReviewWorkflow::class);
if (in_array($argv[1] ?? '', ['worker', 'withdraw', 'submit', 'report', 'revise'], true)) {
    [$script, $mode, $actor, $conference, $paper, $reviewer, $hold] = $argv;
    if ($hold === 'yes') {
        DB::beginTransaction();
    }
    echo 'READY'.PHP_EOL;
    fgets(STDIN);
    try {
        if ($mode === 'withdraw') {
            app(PaperWorkflow::class)->withdraw((int) $actor, (int) $paper);
            echo 'WITHDRAWN'.PHP_EOL;
            exit;
        }
        if ($mode === 'revise') {
            app(PaperWorkflow::class)->revise((int) $actor, (int) $paper, ['title' => 'Concurrent revision', 'abstract' => 'Synthetic', 'request_key' => (string) Str::uuid()],
                new UploadedFile(__DIR__.'/../Fixtures/anonymous-paper.pdf', 'anonymous.pdf', 'application/pdf', UPLOAD_ERR_OK, true));
            echo 'REVISED'.PHP_EOL;
            exit;
        }
        if ($mode === 'submit') {
            $workflow->submit((int) $actor, (int) $paper, ['quality' => 3, 'originality' => 4, 'comment' => 'Synthetic review']);
            echo 'SUBMITTED'.PHP_EOL;
            if ($hold === 'yes') {
                fgets(STDIN);
                DB::commit();
            }
            exit;
        }
        if ($mode === 'report') {
            $workflow->report((int) $actor, (int) $paper, 'disclosure', 'Synthetic identity report');
            echo 'REPORTED'.PHP_EOL;
            exit;
        }
        $id = $workflow->invite((int) $actor, (int) $conference, (int) $paper, (int) $reviewer, '2027-01-05T00:00:00Z');
        echo 'INVITED '.$id.PHP_EOL;
        if ($hold === 'yes') {
            fgets(STDIN);
            DB::commit();
        }
    } catch (HttpExceptionInterface $error) {
        echo 'HTTP '.$error->getStatusCode().PHP_EOL;
    }
    exit;
}
if (($argv[1] ?? '') !== 'run') {
    throw new LogicException('Specify run to create synthetic test records.');
}
if (Artisan::call('migrate:fresh', ['--force' => true]) !== 0 || Artisan::call('db:seed', ['--force' => true]) !== 0) {
    throw new RuntimeException('Fixture migration or seed failed.');
}
$chair = User::where('email', 'organizer.a@example.test')->sole();
$author = User::where('email', 'member@example.test')->sole();
$reviewer = User::where('email', 'organizer.b@example.test')->sole();
$con = Conference::where('created_by', $chair->id)->sole();
$management = app(ConferenceManagement::class);
$management->settings($chair->id, $con->id, ['title' => 'Review race', 'timezone' => 'UTC', 'call_text' => 'Synthetic',
    'contact_email' => 'race@example.test', 'event_start' => '2027-02-01T09:00', 'event_end' => '2027-02-02T09:00']);
$management->track($chair->id, $con->id, null, ['title' => 'Race']);
$management->schedule($chair->id, $con->id, ['submission_start' => '2027-01-01T00:00', 'submission_end' => '2027-01-10T00:00',
    'review_start' => '2027-01-01T00:00', 'review_end' => '2027-01-10T00:00']);
$management->publish($chair->id, $con->id);
DB::table('conference_scientific_roles')->insert(['conference_id' => $con->id, 'user_id' => $chair->id]);
$member = $workflow->grant($chair->id, $con->id, $reviewer->id, 1);
$papers = [];
foreach (['A', 'B'] as $label) {
    $file = UploadedFile::fake()->createWithContent('anonymous.pdf', file_get_contents(__DIR__.'/../Fixtures/anonymous-paper.pdf'));
    $paper = app(PaperWorkflow::class)->create($author->id, $con->id, ['title' => 'Race '.$label, 'abstract' => 'Synthetic',
        'coauthors' => [], 'track_id' => $con->tracks()->sole()->id, 'request_key' => (string) Str::uuid()], $file);
    app(PaperWorkflow::class)->screen($chair->id, $con->id, $paper->id, ['version_id' => $paper->currentVersion->id, 'outcome' => 'pass']);
    $workflow->assess($chair->id, $con->id, $paper->id, $member, ['outcome' => 'clear', 'reason' => 'Synthetic identity and relation checks',
        'identity_checked' => true, 'affiliation_checked' => true, 'collaboration_checked' => true,
        'identity_relation' => 'distinct', 'affiliation_relation' => 'distinct', 'collaboration_relation' => 'none']);
    $papers[] = $paper->id;
}
function startWorker(int $actor, int $conference, int $paper, int $reviewer, string $hold, string $mode = 'worker'): array
{
    $process = proc_open([PHP_BINARY, __FILE__, $mode, (string) $actor, (string) $conference, (string) $paper, (string) $reviewer, $hold],
        [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, base_path());
    if (! is_resource($process) || trim(fgets($pipes[1])) !== 'READY') {
        throw new RuntimeException('Worker did not start.');
    }
    return [$process, $pipes];
}
[$first, $a] = startWorker($chair->id, $con->id, $papers[0], $member, 'yes');
[$second, $b] = startWorker($chair->id, $con->id, $papers[1], $member, 'no');
fwrite($a[0], "go\n");
$resultA = trim(fgets($a[1]));
fwrite($b[0], "go\n");
usleep(300000);
fwrite($a[0], "commit\n");
$resultB = trim(fgets($b[1]));
foreach ([$a, $b] as $streams) {
    foreach ($streams as $stream) { fclose($stream); }
}
$firstExit = proc_close($first);
$secondExit = proc_close($second);
$count = DB::table('review_assignments')->where('conference_id', $con->id)->where('reviewer_id', $member)->count();
if (! str_starts_with($resultA, 'INVITED ') || $resultB !== 'HTTP 409' || $count !== 1 || $firstExit !== 0 || $secondExit !== 0) {
    throw new RuntimeException("Unexpected race outcomes: $resultA, $resultB, count $count, exits $firstExit/$secondExit");
}
echo "PASS capacity race: $resultA; $resultB; committed assignments $count".PHP_EOL;

$firstId = DB::table('review_assignments')->where('paper_id', $papers[0])->value('id');
$workflow->cancel($chair->id, $con->id, $papers[0], $firstId, 'Release synthetic capacity');
[$invite, $a] = startWorker($chair->id, $con->id, $papers[1], $member, 'yes');
[$withdraw, $b] = startWorker($author->id, $con->id, $papers[1], $member, 'no', 'withdraw');
fwrite($a[0], "go\n");
$resultA = trim(fgets($a[1]));
fwrite($b[0], "go\n");
usleep(300000);
fwrite($a[0], "commit\n");
$resultB = trim(fgets($b[1]));
foreach ([$a, $b] as $streams) {
    foreach ($streams as $stream) { fclose($stream); }
}
$inviteExit = proc_close($invite);
$withdrawExit = proc_close($withdraw);
$state = DB::table('review_assignments')->where('paper_id', $papers[1])->value('state');
if (! str_starts_with($resultA, 'INVITED ') || $resultB !== 'WITHDRAWN' || $state !== 'cancelled' || $inviteExit !== 0 || $withdrawExit !== 0) {
    throw new RuntimeException("Unexpected withdrawal race: $resultA; $resultB; $state");
}
echo "PASS withdrawal race: $resultA; $resultB; final assignment $state".PHP_EOL;

// A fresh invitation pins the current version while a concurrent author revision waits.
[$invite, $a] = startWorker($chair->id, $con->id, $papers[0], $member, 'yes');
[$revise, $b] = startWorker($author->id, $con->id, $papers[0], $member, 'no', 'revise');
fwrite($a[0], "go\n");
$resultA = trim(fgets($a[1]));
fwrite($b[0], "go\n");
usleep(300000);
fwrite($a[0], "commit\n");
$resultB = trim(fgets($b[1]));
foreach ([$a, $b] as $streams) {
    foreach ($streams as $stream) { fclose($stream); }
}
$inviteExit = proc_close($invite);
$reviseExit = proc_close($revise);
$versions = DB::table('paper_versions')->where('paper_id', $papers[0])->count();
if (! str_starts_with($resultA, 'INVITED ') || $resultB !== 'HTTP 409' || $versions !== 1 || $inviteExit !== 0 || $reviseExit !== 0) {
    throw new RuntimeException("Unexpected revision race: $resultA; $resultB; versions $versions");
}
$id = (int) substr($resultA, strlen('INVITED '));
echo "PASS version race: $resultA; $resultB; committed versions $versions".PHP_EOL;
$workflow->respond($reviewer->id, $id, true);
[$submit, $a] = startWorker($reviewer->id, $con->id, $id, $member, 'yes', 'submit');
[$report, $b] = startWorker($reviewer->id, $con->id, $id, $member, 'no', 'report');
fwrite($a[0], "go\n");
$resultA = trim(fgets($a[1]));
fwrite($b[0], "go\n");
usleep(300000);
fwrite($a[0], "commit\n");
$resultB = trim(fgets($b[1]));
foreach ([$a, $b] as $streams) {
    foreach ($streams as $stream) { fclose($stream); }
}
$submitExit = proc_close($submit);
$reportExit = proc_close($report);
$state = DB::table('review_assignments')->where('id', $id)->value('state');
$valid = DB::transaction(fn () => app(\App\Modules\Review\Contracts\ValidReviewCount::class)->forPaper($con->id, $papers[0]));
if ($resultA !== 'SUBMITTED' || $resultB !== 'REPORTED' || $state !== 'cancelled' || $valid !== 0 || $submitExit !== 0 || $reportExit !== 0) {
    throw new RuntimeException("Unexpected disclosure race: $resultA; $resultB; $state; valid $valid");
}
echo "PASS disclosure race: $resultA; $resultB; final assignment $state; valid $valid".PHP_EOL;
