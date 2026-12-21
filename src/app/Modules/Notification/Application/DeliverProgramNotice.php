<?php

namespace App\Modules\Notification\Application;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Throwable;

final class DeliverProgramNotice implements ShouldQueue
{
    public int $tries = 3;
    public function __construct(public readonly int $noticeId) {}

    public function handle(): void
    {
        DB::table('program_notifications')->where('id',$this->noticeId)->where('state','queued')
            ->update(['state'=>'delivered','delivered_at'=>now()]);
    }

    public function failed(?Throwable $error): void
    {
        DB::table('program_notifications')->where('id',$this->noticeId)->where('state','queued')->update(['state'=>'failed']);
    }
}
