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
        $this->assertTransaction();
        foreach (array_unique($recipients) as $recipient) {
            $id = DB::table('program_notifications')->insertGetId(['conference_id'=>$conference,'publication_id'=>$publication,
                'version'=>$version,'recipient_id'=>$recipient,'state'=>'queued','created_at'=>now()]);
            Queue::connection('database')->push(new DeliverProgramNotice($id));
        }
    }

    public function summary(int $conference): array
    {
        return DB::table('program_notifications')->where('conference_id',$conference)
            ->selectRaw('publication_id, version, state, COUNT(*) AS total')
            ->groupBy('publication_id','version','state')->orderByDesc('version')->orderBy('state')->get()->all();
    }

    public function retry(int $conference,int $publication): void
    {
        $this->assertTransaction();
        $notices=DB::table('program_notifications')->where('conference_id',$conference)
            ->where('publication_id',$publication)->where('state','failed')->orderBy('id')->lockForUpdate()->get(['id']);
        foreach ($notices as $notice) {
            DB::table('program_notifications')->where('id',$notice->id)->update(['state'=>'queued','delivered_at'=>null]);
            Queue::connection('database')->push(new DeliverProgramNotice($notice->id));
        }
    }

    private function assertTransaction(): void
    {
        if (DB::transactionLevel() === 0 || config('queue.connections.database.connection') !== null &&
            config('queue.connections.database.connection') !== config('database.default')) {
            throw new LogicException('Program notices require the same database transaction.');
        }
    }

    public function inbox(int $recipient): array
    {
        return DB::table('program_notifications')->where('recipient_id',$recipient)->where('state','delivered')
            ->orderByDesc('id')->get(['conference_id','version'])->all();
    }
}
