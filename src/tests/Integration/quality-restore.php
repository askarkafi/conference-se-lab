<?php
// Recovery fixture phases, driven by a dedicated isolated MariaDB dump/restore runner.
putenv('APP_ENV=testing');
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Modules\Audit\Application\RetentionWorkflow;
use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Identity\Http\EnsureRestoredData;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Submission\Application\PaperWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

function ensure(bool $condition,string $message): void { if (!$condition) { throw new RuntimeException($message); } }
$connection=DB::connection();$name=$connection->getDatabaseName();$phase=$argv[1]??'';
ensure($connection->getConfig('host')==='127.0.0.1' && str_contains((string)$connection->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION),'MariaDB'),'Dedicated loopback MariaDB required');
ensure(($phase==='restore' && preg_match('/^conferencese_restore_[a-f0-9]{12}$/',$name)) || (in_array($phase,['prepare','delete'],true) && $name==='conferencese_test'),'Unsafe recovery schema');
if ($phase==='prepare') {
    ensure(Artisan::call('migrate:fresh',['--force'=>true])===0 && Artisan::call('db:seed',['--force'=>true])===0,'Migrations failed');
    Carbon::setTestNow(Carbon::parse('2027-01-02T00:00:00Z'));
    $author=User::where('email','member@example.test')->sole();$management=app(ConferenceManagement::class);
    $papers=[];
    foreach (['organizer.a@example.test','organizer.b@example.test'] as $email) {
        $organizer=User::where('email',$email)->sole();$conference=Conference::where('created_by',$organizer->id)->sole();
        $management->settings($organizer->id,$conference->id,['title'=>'Synthetic recovery conference','timezone'=>'UTC','call_text'=>'Synthetic recovery','contact_email'=>'recovery@example.test','event_start'=>'2027-02-01T09:00','event_end'=>'2027-02-02T09:00']);
        $management->track($organizer->id,$conference->id,null,['title'=>'Synthetic recovery track']);
        $management->schedule($organizer->id,$conference->id,['submission_start'=>'2027-01-01T00:00','submission_end'=>'2027-01-10T00:00']);
        $management->publish($organizer->id,$conference->id);
        $paper=app(PaperWorkflow::class)->create($author->id,$conference->id,['title'=>'Synthetic recovery manuscript','abstract'=>'Synthetic abstract','track_id'=>$conference->tracks()->sole()->id,'coauthors'=>[],'request_key'=>(string)Str::uuid()],new UploadedFile(base_path('tests/Fixtures/anonymous-paper.pdf'),'synthetic.pdf','application/pdf',UPLOAD_ERR_OK,true));
        $version=$paper->currentVersion()->firstOrFail();
        $papers[]=['conference'=>$conference->id,'owner'=>$organizer->id,'version'=>$version->id,'path'=>$version->private_path,'hash'=>hash('sha256',Storage::disk('papers')->get($version->private_path))];
    }
    app(ConferencePermissions::class)->provision($papers[1]['owner'],$papers[0]['conference'],$papers[0]['owner'],'retention');
    echo json_encode($papers,JSON_THROW_ON_ERROR).PHP_EOL;exit;
}
$fixture=json_decode(file_get_contents($argv[2]),true,512,JSON_THROW_ON_ERROR);[$expired,$keep]=$fixture;
$workflow=app(RetentionWorkflow::class);
if ($phase==='delete') {
    Carbon::setTestNow(Carbon::parse('2028-03-01T00:00:00Z'));
    $ledger=$workflow->apply($expired['owner'],$expired['conference']);
    ensure(!Storage::disk('papers')->exists($expired['path']),'Expired source file still present');
    ensure(Storage::disk('papers')->exists($keep['path']),'Foreign conference file removed');
    file_put_contents($argv[3],Storage::disk('local')->get($ledger));
    echo 'Source retention applied, signed ledger retained independently'.PHP_EOL;exit;
}
Carbon::setTestNow(Carbon::parse('2027-01-02T00:00:00Z'));
ensure(config('app.restore_pending'),'Restore must be closed');
try { app(EnsureRestoredData::class)->handle(Request::create('/en/papers'),fn()=>response('unexpected'));throw new RuntimeException('Restore access was not blocked'); }
catch (HttpExceptionInterface $error) { ensure($error->getStatusCode()===503,'Expected 503 before replay'); }
foreach ($fixture as $paper) {
    ensure(DB::table('paper_versions')->where('id',$paper['version'])->whereNull('content_deleted_at')->exists(),'Backup metadata missing');
    ensure(hash('sha256',Storage::disk('papers')->get($paper['path']))===$paper['hash'],'Restored file hash mismatch');
}
$workflow->apply($expired['owner'],$expired['conference'],file_get_contents($argv[3]));
ensure(DB::table('paper_versions')->where('id',$expired['version'])->whereNotNull('content_deleted_at')->exists(),'Deletion marker absent');
ensure(!Storage::disk('papers')->exists($expired['path']),'Expired restored file exposed');
ensure(hash('sha256',Storage::disk('papers')->get($keep['path']))===$keep['hash'],'Foreign conference changed');
config(['app.restore_pending'=>false]);
ensure(app(EnsureRestoredData::class)->handle(Request::create('/en/papers'),fn()=>response('ready'))->getStatusCode()===200,'Restore guard not reopened');
echo 'PASS restored SQL metadata, both file hashes, 503 gate, signed deletion replay and unrelated conference preservation'.PHP_EOL;
