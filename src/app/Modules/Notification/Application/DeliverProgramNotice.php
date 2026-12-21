<?php

namespace App\Modules\Notification\Application;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Throwable;

final class DeliverProgramNotice implements ShouldQueue
{
    public int $tries = 3;
    public function __construct(public readonly int $noticeId) {}

    public function handle(InboxDelivery $delivery): void
    {
        DB::transaction(function () use ($delivery): void {
            $notice=DB::table('program_notifications')->lockForUpdate()->find($this->noticeId);
            if ($notice?->state==='queued') {
                $delivery->deliverProgram($this->noticeId);
            }
        },3);
    }

    public function failed(?Throwable $error): void
    {
        DB::table('program_notifications')->where('id',$this->noticeId)->where('state','queued')->update(['state'=>'failed']);
    }
}
