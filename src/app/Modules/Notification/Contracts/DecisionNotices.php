<?php

namespace App\Modules\Notification\Contracts;

use App\Modules\Notification\Application\DeliverDecisionNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use LogicException;

final class DecisionNotices
{
    public function enqueue(int $conference, int $publication, int $recipient): void
    {
        if (DB::transactionLevel() === 0 || config('queue.connections.database.connection') !== null &&
            config('queue.connections.database.connection') !== config('database.default')) {
            throw new LogicException('Decision notice must use the same database transaction.');
        }
        $id = DB::table('decision_notifications')->insertGetId(['conference_id' => $conference,
            'publication_id' => $publication, 'recipient_id' => $recipient, 'state' => 'queued', 'created_at' => now(), 'updated_at' => now()]);
        Queue::connection('database')->push(new DeliverDecisionNotice($id));
    }

    public function inbox(int $recipient): array
    {
        return DB::table('decision_notifications')->where('recipient_id', $recipient)->where('state','delivered')
            ->orderByDesc('id')->get(['id','conference_id','publication_id','delivered_at'])->all();
    }

    public function retry(int $conference, int $publication): void
    {
        $notice = DB::table('decision_notifications')->where('conference_id',$conference)->where('publication_id',$publication)->lockForUpdate()->first();
        abort_unless($notice && $notice->state === 'failed', 409);
        DB::table('decision_notifications')->where('id',$notice->id)->update(['state'=>'queued','updated_at'=>now()]);
        Queue::connection('database')->push(new DeliverDecisionNotice($notice->id));
    }
}
