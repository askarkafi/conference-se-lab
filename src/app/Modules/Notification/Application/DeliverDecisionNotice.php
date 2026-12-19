<?php

namespace App\Modules\Notification\Application;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Throwable;

final class DeliverDecisionNotice implements ShouldQueue
{
    public int $tries = 3;
    public function __construct(public readonly int $noticeId) {}

    public function handle(InboxDelivery $delivery): void
    {
        try {
            DB::transaction(function () use ($delivery): void {
                $notice = DB::table('decision_notifications')->lockForUpdate()->find($this->noticeId);
                if (! $notice || $notice->state !== 'queued') {
                    return;
                }
                $delivery->deliver($this->noticeId);
                DB::table('decision_notifications')->where('id', $this->noticeId)->increment('attempts');
            }, 3);
        } catch (Throwable $failure) {
            DB::table('decision_notifications')->where('id', $this->noticeId)->where('state', 'queued')->increment('attempts');
            throw $failure;
        }
    }

    public function failed(?Throwable $error): void
    {
        DB::table('decision_notifications')->where('id',$this->noticeId)->where('state','queued')->update([
            'state'=>'failed','updated_at'=>now(),
        ]);
    }
}
