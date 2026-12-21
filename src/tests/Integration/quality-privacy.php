<?php
putenv('APP_ENV=testing');
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

$connection=DB::connection();
if ($connection->getDatabaseName()!=='conferencese_test' || $connection->getConfig('host')!=='127.0.0.1') {
    throw new LogicException('Dedicated test database is required');
}
$users=DB::table('users')->get(['email','password']);
$violations=0;
foreach ($users as $user) {
    if (!str_ends_with($user->email,'@example.test') || password_get_info($user->password)['algoName']==='unknown') { $violations++; }
}
$papers=DB::table('paper_versions')->get(['title','private_path','file_sha256']);
$fixtureHash=hash_file('sha256',base_path('tests/Fixtures/anonymous-paper.pdf'));
$files=Storage::disk('papers')->allFiles();
foreach ($files as $file) {
    if (hash('sha256',Storage::disk('papers')->get($file))!==$fixtureHash) { $violations++; }
}
foreach ($papers as $paper) {
    if (!str_starts_with($paper->title,'Synthetic ') || !in_array($paper->file_sha256,[$fixtureHash,hash('sha256','')],true)) { $violations++; }
    if ($paper->file_sha256===$fixtureHash && !Storage::disk('papers')->exists($paper->private_path)) { $violations++; }
}
$secrets=array_filter([(string)config('app.key'),(string)$connection->getConfig('password'),'QualitySynthetic!123','LocalDemo!051']);
$logs=array_filter([...(glob(storage_path('logs/*.log'))?:[]),storage_path('http.log')],is_file(...));
foreach ($logs as $log) {
    $handle=fopen($log,'rb');
    while (($line=fgets($handle))!==false) {
        foreach ($secrets as $secret) { if (str_contains($line,$secret)) { $violations++; } }
        preg_match_all('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/',$line,$matches);
        foreach ($matches[0] as $email) { if (!str_ends_with($email,'@example.test')) { $violations++; } }
    }
    fclose($handle);
}
$result=['users'=>$users->count(),'paper_versions'=>$papers->count(),'actual_synthetic_files'=>count($files),'logs_scanned'=>count($logs),'violations'=>$violations];
echo json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL;
exit($violations?1:0);
