<?php

namespace App\Modules\Notification\Contracts;

use App\Modules\Notification\Application\DeliverProgramNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use LogicException;

final class ProgramNotices
{
    public function enqueue(int $conference, int $publication, int $version, array $recipients): void
    {
        if (DB::transactionLevel() === 0 || config('queue.connections.database.connection') !== null &&
            config('queue.connections.database.connection') !== config('database.default')) {
            throw new LogicException('Program notices require the same database transaction.');
        }
        foreach (array_unique($recipients) as $recipient) {
            $id = DB::table('program_notifications')->insertGetId(['conference_id'=>$conference,'publication_id'=>$publication,
                'version'=>$version,'recipient_id'=>$recipient,'state'=>'queued','created_at'=>now()]);
            Queue::connection('database')->push(new DeliverProgramNotice($id));
        }
    }

    public function inbox(int $recipient): array
    {
        return DB::table('program_notifications')->where('recipient_id',$recipient)->where('state','delivered')
            ->orderByDesc('id')->get(['conference_id','version'])->all();
    }
}
