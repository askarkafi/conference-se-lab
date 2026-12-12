<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$tables = ['migrations', 'users', 'conferences', 'memberships', 'submissions', 'reviews',
    'decisions', 'audit_events', 'notices', 'captured_deliveries', 'jobs', 'failed_jobs'];
$migrations = DB::table('migrations')->orderBy('id')->get();
$expected = array_map(fn (string $file): string => basename($file, '.php'), glob(database_path('migrations/*.php')));
abort_unless($migrations->pluck('migration')->all() === $expected, 500, 'Migration ledger is incomplete');
echo "-- T-041 initial install. Select an empty dedicated database before importing.\n";
echo "SET NAMES utf8mb4;\n\n";
foreach ($tables as $table) {
    $definition = (array) DB::selectOne("SHOW CREATE TABLE `$table`");
    echo preg_replace('/ AUTO_INCREMENT=\d+/', '', $definition['Create Table']).";\n\n";
}
foreach ($migrations as $row) {
    $migration = DB::getPdo()->quote($row->migration);
    echo "INSERT INTO migrations (id,migration,batch) VALUES (".(int) $row->id.",$migration,".(int) $row->batch.");\n";
}
