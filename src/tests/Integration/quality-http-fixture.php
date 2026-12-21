<?php
// Synthetic fixture for the isolated T-081 HTTP and restore checks.
putenv('APP_ENV=testing');
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Registration\Application\RegistrationWorkflow;
use App\Modules\Program\Application\ProgramWorkflow;

$connection=DB::connection();
if ($connection->getDatabaseName()!=='conferencese_test' || $connection->getConfig('host')!=='127.0.0.1' || !str_contains((string)$connection->getPdo()->getAttribute(PDO::ATTR_SERVER_VERSION),'MariaDB')) {
    throw new LogicException('Expected dedicated loopback test database.');
}
if (Artisan::call('migrate:fresh',['--force'=>true])!==0 || Artisan::call('db:seed',['--force'=>true])!==0) { throw new RuntimeException('Fixture setup failed'); }
$owner=User::where('email','organizer.a@example.test')->sole();
$conference=Conference::where('created_by',$owner->id)->sole();
$management=app(ConferenceManagement::class);
$start=now()->addMonth()->startOfDay()->addHours(9);
$management->settings($owner->id,$conference->id,['title'=>'Synthetic quality conference','timezone'=>'UTC','call_text'=>'Synthetic quality call','contact_email'=>'quality@example.test','event_start'=>$start->format('Y-m-d\TH:i'),'event_end'=>$start->copy()->addDay()->format('Y-m-d\TH:i')]);
$management->track($owner->id,$conference->id,null,['title'=>'Synthetic quality track']);
$management->schedule($owner->id,$conference->id,['submission_start'=>now()->subDay()->format('Y-m-d\TH:i'),'submission_end'=>now()->addWeek()->format('Y-m-d\TH:i')]);
$management->publish($owner->id,$conference->id);
$track=$conference->tracks()->sole()->id;
$policy=$conference->publication()->sole()->policy_version_id;
app(RegistrationWorkflow::class)->settings($owner->id,$conference->id,['capacity'=>100,'amount'=>0,'reservation_minutes'=>15,'opens_at'=>now()->subDay()->format('Y-m-d\TH:i'),'closes_at'=>now()->addWeek()->format('Y-m-d\TH:i')]);
$program=app(ProgramWorkflow::class);
$program->venue($owner->id,$conference->id,'Synthetic quality hall');
$venue=DB::table('program_venues')->where('conference_id',$conference->id)->sole();
$program->session($owner->id,$conference->id,null,['venue_id'=>$venue->id,'title'=>'Synthetic quality session','starts_at'=>$start->format('Y-m-d\TH:i'),'ends_at'=>$start->copy()->addHour()->format('Y-m-d\TH:i')]);
$program->publish($owner->id,$conference->id);
$users=[];
DB::transaction(function () use ($conference,$track,$policy,&$users): void {
    for ($n=1;$n<=50;$n++) {
        $user=User::create(['name'=>'Synthetic quality user '.$n,'email'=>'quality-'.$n.'@example.test','password'=>'QualitySynthetic!123','active'=>true]);
        for ($i=1;$i<=20;$i++) {
            $key=(string)Str::uuid();$hash=hash('sha256',$key);
            $paper=DB::table('papers')->insertGetId(['conference_id'=>$conference->id,'track_id'=>$track,'corresponding_id'=>$user->id,'status'=>'submitted','request_key'=>$key,'request_fingerprint'=>$hash,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('paper_authors')->insert(['paper_id'=>$paper,'position'=>1,'name'=>$user->name]);
            DB::table('paper_versions')->insert(['paper_id'=>$paper,'conference_id'=>$conference->id,'policy_version_id'=>$policy,'number'=>1,'request_key'=>$key,'request_fingerprint'=>$hash,'title'=>'Synthetic load paper '.$n.'-'.$i,'abstract'=>'Synthetic load abstract','private_path'=>'synthetic-load/'.$key.'.pdf','bytes'=>0,'file_sha256'=>hash('sha256',''),'metadata_flags'=>'[]','anonymous_confirmed_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
            if ($i===1) { $users[]=['email'=>$user->email,'paper'=>$paper]; }
        }
    }
});
echo json_encode(['conference'=>$conference->id,'users'=>$users,'paper_count'=>DB::table('papers')->count()],JSON_THROW_ON_ERROR).PHP_EOL;
