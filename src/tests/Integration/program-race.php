<?php

// Run only on the dedicated disposable MariaDB test schema.
putenv('APP_ENV=testing');
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Program\Application\ProgramWorkflow;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

$connection=DB::connection();
if ($connection->getDatabaseName()!=='conferencese_test' ||
    !in_array($connection->getConfig('host'),['localhost','127.0.0.1'],true) ||
    !str_contains((string)$connection->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION),'MariaDB')) {
    throw new LogicException('Expected dedicated local MariaDB test schema.');
}
$workflow=app(ProgramWorkflow::class);
if (in_array($argv[1]??'',['session','assign','publish'],true)) {
    [$script,$mode,$actor,$conference,$encoded,$hold]=$argv;
    $data=json_decode(base64_decode($encoded),true,512,JSON_THROW_ON_ERROR);
    if ($hold==='yes') { DB::beginTransaction(); }
    echo 'READY'.PHP_EOL; fgets(STDIN);
    try {
        switch ($mode) {
            case 'session': $workflow->session((int)$actor,(int)$conference,null,$data); $result='SAVED'; break;
            case 'assign': $workflow->assign((int)$actor,(int)$conference,$data['session'],$data['paper'],$data['email']);$result='ASSIGNED';break;
            case 'publish': $result='PUBLISHED '.$workflow->publish((int)$actor,(int)$conference);break;
        }
        echo $result.PHP_EOL;
        if ($hold==='yes') { fgets(STDIN); DB::commit(); }
    } catch (ValidationException $error) { echo 'VALIDATION '.array_key_first($error->errors()).PHP_EOL; }
    catch (Throwable $failure) { echo 'ERROR '.$failure->getMessage().PHP_EOL; exit(1); }
    exit;
}
if (($argv[1]??'')!=='run') { throw new LogicException('Specify run'); }
if (Artisan::call('migrate:fresh',['--force'=>true])!==0 || Artisan::call('db:seed',['--force'=>true])!==0) { throw new RuntimeException('Fixture setup failed'); }
$organizer=User::where('email','organizer.a@example.test')->sole();
$presenter=User::where('email','member@example.test')->sole();
$con=Conference::where('created_by',$organizer->id)->sole();
$management=app(ConferenceManagement::class);
$management->settings($organizer->id,$con->id,['title'=>'Program race','timezone'=>'UTC','call_text'=>'Synthetic',
    'contact_email'=>'race@example.test','event_start'=>'2027-02-01T09:00','event_end'=>'2027-02-02T09:00']);
$management->track($organizer->id,$con->id,null,['title'=>'Race']);
$management->schedule($organizer->id,$con->id,['submission_start'=>'2027-01-01T00:00','submission_end'=>'2027-01-10T00:00']);
$management->publish($organizer->id,$con->id);
$workflow->venue($organizer->id,$con->id,'Hall A');$workflow->venue($organizer->id,$con->id,'Hall B');
$a=DB::table('program_venues')->where('name','Hall A')->value('id');$b=DB::table('program_venues')->where('name','Hall B')->value('id');

function startWorker(string $mode,int $actor,int $conference,array $data,string $hold): array
{
    $process=proc_open([PHP_BINARY,__FILE__,$mode,(string)$actor,(string)$conference,base64_encode(json_encode($data,JSON_THROW_ON_ERROR)),$hold],
        [['pipe','r'],['pipe','w'],['pipe','w']],$pipes,base_path());
    if (!is_resource($process) || trim(fgets($pipes[1]))!=='READY') { throw new RuntimeException('Worker failed'); }
    return [$process,$pipes];
}
function race(array $left,array $right): array
{
    [$first,$a]=$left;[$second,$b]=$right;
    fwrite($a[0],"go\n");$resultA=trim(fgets($a[1]));
    fwrite($b[0],"go\n");usleep(300000);fwrite($a[0],"commit\n");$resultB=trim(fgets($b[1]));
    foreach ([$a,$b] as $streams) { foreach ($streams as $stream) { fclose($stream); } }
    if (proc_close($first)!==0 || proc_close($second)!==0) { throw new RuntimeException('Worker failed'); }
    return [$resultA,$resultB];
}
function slot(int $venue,string $title): array
{ return ['venue_id'=>$venue,'title'=>$title,'starts_at'=>'2027-02-01T09:00','ends_at'=>'2027-02-01T10:00']; }
[$first,$second]=race(startWorker('session',$organizer->id,$con->id,slot($a,'First'),'yes'),startWorker('session',$organizer->id,$con->id,slot($a,'Second'),'no'));
if ($first!=='SAVED' || $second!=='VALIDATION venue_id' || DB::table('program_sessions')->count()!==1) { throw new RuntimeException("Venue race failed: $first / $second"); }
echo "PASS venue overlap race: $first; $second".PHP_EOL;
$workflow->session($organizer->id,$con->id,null,slot($b,'Concurrent other venue'));
$sessions=DB::table('program_sessions')->orderBy('id')->pluck('id')->all();
function acceptedPaper(Conference $con,User $organizer,User $presenter,string $title): int
{
    $policy=$con->publication()->sole()->policy_version_id; $track=$con->tracks()->sole()->id;
    $paper=DB::table('papers')->insertGetId(['conference_id'=>$con->id,'track_id'=>$track,'corresponding_id'=>$presenter->id,
        'status'=>'accepted','request_key'=>(string)Str::uuid(),'request_fingerprint'=>str_repeat('a',64),'created_at'=>now(),'updated_at'=>now()]);
    DB::table('paper_versions')->insert(['conference_id'=>$con->id,'paper_id'=>$paper,'policy_version_id'=>$policy,'number'=>1,'request_key'=>(string)Str::uuid(),
        'request_fingerprint'=>str_repeat('a',64),'title'=>$title,'abstract'=>'Synthetic abstract','private_path'=>'synthetic/'.$paper,'bytes'=>1,'file_sha256'=>str_repeat('a',64),
        'metadata_flags'=>'[]','anonymous_confirmed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
    $decision=DB::table('scientific_decisions')->insertGetId(['conference_id'=>$con->id,'paper_id'=>$paper,'actor_id'=>$organizer->id,'policy_version_id'=>$policy,
        'outcome'=>'accepted','reason'=>'Synthetic','created_at'=>now(),'updated_at'=>now()]);
    DB::table('decision_publications')->insert(['conference_id'=>$con->id,'decision_id'=>$decision,'version'=>1,'actor_id'=>$organizer->id,
        'policy_version_id'=>$policy,'outcome'=>'accepted','reason'=>'Synthetic','valid_reviews'=>2,'published_at'=>now()]);
    return $paper;
}
$papers=[];
foreach (['Synthetic accepted A','Synthetic accepted B'] as $title) {
    $papers[]=acceptedPaper($con,$organizer,$presenter,$title);
}
[$first,$second]=race(startWorker('assign',$organizer->id,$con->id,['session'=>$sessions[0],'paper'=>$papers[0],'email'=>$presenter->email],'yes'),
    startWorker('assign',$organizer->id,$con->id,['session'=>$sessions[1],'paper'=>$papers[1],'email'=>$presenter->email],'no'));
if ($first!=='ASSIGNED' || $second!=='VALIDATION presenter_email' || DB::table('program_presentations')->count()!==1) { throw new RuntimeException("Presenter race failed: $first / $second"); }
echo "PASS presenter overlap race: $first; $second".PHP_EOL;
[$first,$second]=race(startWorker('publish',$organizer->id,$con->id,[],'yes'),startWorker('publish',$organizer->id,$con->id,[],'no'));
if ($first!=='PUBLISHED 1' || $second!=='PUBLISHED 1' || DB::table('program_publications')->count()!==1 || DB::table('program_notifications')->count()!==1 || DB::table('jobs')->count()!==1) { throw new RuntimeException("Publication race failed: $first / $second"); }
echo "PASS publication race: $first; $second; publications 1; notices 1; jobs 1".PHP_EOL;

$other=User::where('email','organizer.b@example.test')->sole();
$otherCon=Conference::where('created_by',$other->id)->sole();
$management->settings($other->id,$otherCon->id,['title'=>'Second program race','timezone'=>'Asia/Tehran','call_text'=>'Synthetic',
    'contact_email'=>'other@example.test','event_start'=>'2027-02-01T12:30','event_end'=>'2027-02-02T12:30']);
$management->track($other->id,$otherCon->id,null,['title'=>'Race']);
$management->schedule($other->id,$otherCon->id,['submission_start'=>'2027-01-01T00:00','submission_end'=>'2027-01-10T00:00']);
$management->publish($other->id,$otherCon->id);
$workflow->venue($other->id,$otherCon->id,'Other Hall');
$otherVenue=DB::table('program_venues')->where('conference_id',$otherCon->id)->value('id');
$workflow->session($organizer->id,$con->id,null,['title'=>'UTC session','venue_id'=>$a,'starts_at'=>'2027-02-01T11:00','ends_at'=>'2027-02-01T12:00']);
$workflow->session($other->id,$otherCon->id,null,['title'=>'Tehran session','venue_id'=>$otherVenue,'starts_at'=>'2027-02-01T14:30','ends_at'=>'2027-02-01T15:30']);
$utcSlot=DB::table('program_sessions')->where('title','UTC session')->value('id');
$tehranSlot=DB::table('program_sessions')->where('title','Tehran session')->value('id');
$otherPaper=acceptedPaper($otherCon,$other,$presenter,'Second conference acceptance');
[$first,$second]=race(startWorker('assign',$organizer->id,$con->id,['session'=>$utcSlot,'paper'=>$papers[1],'email'=>$presenter->email],'yes'),
    startWorker('assign',$other->id,$otherCon->id,['session'=>$tehranSlot,'paper'=>$otherPaper,'email'=>$presenter->email],'no'));
if ($first!=='ASSIGNED' || $second!=='VALIDATION presenter_email' || DB::table('program_presentations')->count()!==2) { throw new RuntimeException("Cross-conference presenter race failed: $first / $second"); }
echo "PASS cross-conference presenter race: $first; $second".PHP_EOL;
