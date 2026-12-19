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
$workflow=app(ReviewWorkflow::class);
$decision=app(\App\Modules\Decision\Application\DecisionWorkflow::class);
if (($argv[1] ?? '') === 'worker') {
    [$script,$mode,$actor,$conference,$paper,$hold]=$argv;
    if ($hold==='yes') { DB::beginTransaction(); }
    echo 'READY'.PHP_EOL; fgets(STDIN);
    $id=$decision->publish((int)$actor,(int)$conference,(int)$paper);
    echo 'PUBLISHED '.$id.PHP_EOL;
    if ($hold==='yes') { fgets(STDIN); DB::commit(); }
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
$second=User::create(['name'=>'Second synthetic reviewer','email'=>'race.second@example.test','password'=>'Synthetic!123','active'=>true]);
$secondMember=$workflow->grant($chair->id,$con->id,$second->id,1);
$papers = [];
foreach (['A'] as $label) {
    $file = UploadedFile::fake()->createWithContent('anonymous.pdf', file_get_contents(__DIR__.'/../Fixtures/anonymous-paper.pdf'));
    $paper = app(PaperWorkflow::class)->create($author->id, $con->id, ['title' => 'Race '.$label, 'abstract' => 'Synthetic',
        'coauthors' => [], 'track_id' => $con->tracks()->sole()->id, 'request_key' => (string) Str::uuid()], $file);
    app(PaperWorkflow::class)->screen($chair->id, $con->id, $paper->id, ['version_id' => $paper->currentVersion->id, 'outcome' => 'pass']);
    $workflow->assess($chair->id, $con->id, $paper->id, $member, ['outcome' => 'clear', 'reason' => 'Synthetic identity and relation checks',
        'identity_checked' => true, 'affiliation_checked' => true, 'collaboration_checked' => true,
        'identity_relation' => 'distinct', 'affiliation_relation' => 'distinct', 'collaboration_relation' => 'none']);
    $workflow->assess($chair->id,$con->id,$paper->id,$secondMember,['outcome'=>'clear','reason'=>'Synthetic checks',
        'identity_checked'=>true,'affiliation_checked'=>true,'collaboration_checked'=>true,'identity_relation'=>'distinct','affiliation_relation'=>'distinct','collaboration_relation'=>'none']);
    foreach ([[$member,$reviewer->id],[$secondMember,$second->id]] as [$reviewerMembership,$reviewerUser]) {
        $assignment=$workflow->invite($chair->id,$con->id,$paper->id,$reviewerMembership,'2027-01-05T00:00:00Z');
        $workflow->respond($reviewerUser,$assignment,true);
        $workflow->submit($reviewerUser,$assignment,['quality'=>4,'originality'=>4,'comment'=>'Synthetic review']);
    }
    $decision->record($chair->id,$con->id,$paper->id,'accepted','Synthetic decision');
    $papers[] = $paper->id;
}
function startWorker(int $actor,int $conference,int $paper,string $hold): array
{
    $process=proc_open([PHP_BINARY,__FILE__,'worker',(string)$actor,(string)$conference,(string)$paper,$hold],
        [['pipe','r'],['pipe','w'],['pipe','w']],$pipes,base_path());
    if (!is_resource($process) || trim(fgets($pipes[1]))!=='READY') { throw new RuntimeException('Worker failed'); }
    return [$process,$pipes];
}
[$first,$a]=startWorker($chair->id,$con->id,$papers[0],'yes');
[$second,$b]=startWorker($chair->id,$con->id,$papers[0],'no');
fwrite($a[0],"go\n"); $resultA=trim(fgets($a[1]));
fwrite($b[0],"go\n"); usleep(300000); fwrite($a[0],"commit\n"); $resultB=trim(fgets($b[1]));
foreach ([$a,$b] as $streams) { foreach ($streams as $stream) { fclose($stream); } }
$firstExit=proc_close($first); $secondExit=proc_close($second);
$publications=DB::table('decision_publications')->count(); $notices=DB::table('decision_notifications')->count(); $jobs=DB::table('jobs')->count();
if (!str_starts_with($resultA,'PUBLISHED ') || $resultA!==$resultB || $publications!==1 || $notices!==1 || $jobs!==1 || $firstExit!==0 || $secondExit!==0) {
    throw new RuntimeException("Unexpected publication race $resultA / $resultB: $publications/$notices/$jobs; $firstExit/$secondExit");
}
echo "PASS publication race: $resultA; $resultB; publications $publications; notices $notices; jobs $jobs".PHP_EOL;
