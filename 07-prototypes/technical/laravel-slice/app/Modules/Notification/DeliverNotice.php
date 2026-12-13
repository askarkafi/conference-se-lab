<?php

namespace App\Modules\Notification;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DeliverNotice implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(public readonly int $noticeId) {}

    public function handle(): void
    {
        $retry = DB::transaction(function (): bool {
            $query = DB::table('notices')->where('id', $this->noticeId);
            $notice = $query->lockForUpdate()->first();
            if ($notice === null || $notice->delivered_at !== null) {
                return false;
            }
            $query->increment('attempts');
            if ($notice->fail_first && (int) $notice->attempts === 0) {
                return true;
            }

            // Durable capture sink for the experiment. Nothing is sent to an external provider.
            DB::table('captured_deliveries')->insert(['notice_id' => $this->noticeId, 'created_at' => now()]);
            $query->update(['delivered_at' => now()]);

            return false;
        }, attempts: 3);

        if ($retry) {
            throw new RuntimeException('Synthetic transport failure');
        }
    }
}
