<?php

// Run only on the dedicated disposable MariaDB test schema.
putenv('APP_ENV=testing');
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Modules\Conference\Application\ConferenceManagement;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Infrastructure\User;
use App\Modules\Registration\Application\RegistrationWorkflow;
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
$workflow=app(RegistrationWorkflow::class);
if (in_array($argv[1]??'', ['register','pay'],true)) {
    [$script,$mode,$actor,$conference,$value,$hold]=$argv;
    if ($hold==='yes') { DB::beginTransaction(); }
    echo 'READY'.PHP_EOL; fgets(STDIN);
    try {
        if ($mode==='register') {
            $id=$workflow->register((int)$actor,(int)$conference,$value);
            echo 'REGISTERED '.$id.PHP_EOL;
        } else {
            $workflow->simulate((int)$actor,(int)$conference,(int)$value,'success');
            echo 'PAID'.PHP_EOL;
        }
        if ($hold==='yes') { fgets(STDIN); DB::commit(); }
    } catch (HttpExceptionInterface $error) { echo 'HTTP '.$error->getStatusCode().PHP_EOL; }
    catch (Throwable $failure) { echo 'ERROR '.$failure->getMessage().PHP_EOL; exit(1); }
    exit;
}
if (($argv[1]??'')!=='run') { throw new LogicException('Specify run'); }
if (Artisan::call('migrate:fresh',['--force'=>true])!==0 || Artisan::call('db:seed',['--force'=>true])!==0) { throw new RuntimeException('Fixture setup failed'); }
$chair=User::where('email','organizer.a@example.test')->sole();
$first=User::where('email','member@example.test')->sole();
$second=User::where('email','organizer.b@example.test')->sole();
$con=Conference::where('created_by',$chair->id)->sole();
$management=app(ConferenceManagement::class);
$management->settings($chair->id,$con->id,['title'=>'Registration race','timezone'=>'UTC','call_text'=>'Synthetic',
    'contact_email'=>'race@example.test','event_start'=>'2027-02-01T09:00','event_end'=>'2027-02-02T09:00']);
$management->track($chair->id,$con->id,null,['title'=>'Race']);
$management->schedule($chair->id,$con->id,['submission_start'=>'2027-01-01T00:00','submission_end'=>'2027-01-10T00:00']);
$management->publish($chair->id,$con->id);
$workflow->settings($chair->id,$con->id,['capacity'=>1,'amount'=>150,'reservation_minutes'=>15,'opens_at'=>'2027-01-01T00:00','closes_at'=>'2027-01-10T00:00']);
function startWorker(string $mode,int $actor,int $conference,string $value,string $hold): array
{
    $process=proc_open([PHP_BINARY,__FILE__,$mode,(string)$actor,(string)$conference,$value,$hold],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes,base_path());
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
[$a,$b]=race(startWorker('register',$first->id,$con->id,(string)Str::uuid(),'yes'),startWorker('register',$second->id,$con->id,(string)Str::uuid(),'no'));
if (!str_starts_with($a,'REGISTERED ') || $b!=='HTTP 409' || DB::table('registrations')->count()!==1) { throw new RuntimeException("Capacity race failed: $a / $b"); }
$id=(int)substr($a,strlen('REGISTERED '));
echo "PASS last capacity race: $a; $b".PHP_EOL;
[$a,$b]=race(startWorker('pay',$first->id,$con->id,(string)$id,'yes'),startWorker('pay',$first->id,$con->id,(string)$id,'no'));
if ($a!=='PAID' || $b!=='PAID' || DB::table('registration_payments')->count()!==1 || DB::table('registration_receipts')->count()!==1) { throw new RuntimeException("Payment race failed: $a / $b"); }
echo "PASS callback race: $a; $b; payments 1; receipts 1".PHP_EOL;
