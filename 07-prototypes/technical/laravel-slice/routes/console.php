<?php

use Illuminate\Support\Facades\Schedule;

// Runs through a verified PHP CLI supplied by cPanel Cron Jobs.
Schedule::command('queue:work database --queue=notifications --stop-when-empty --max-time=45 --max-jobs=30 --timeout=30')
    ->everyMinute()
    ->withoutOverlapping(3);
