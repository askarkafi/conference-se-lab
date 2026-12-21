<?php

namespace App\Modules\Registration\Contracts;

use Illuminate\Support\Facades\DB;

final class AuditProjection
{
    public function expired(int $conference,string $before): array
    {
        return DB::table('registration_events')->where('conference_id',$conference)->where('created_at','<=',$before)->pluck('id')->all();
    }

    public function deleteExpired(int $conference,int $id): void
    {
        DB::table('registration_events')->where('conference_id',$conference)->where('id',$id)->delete();
    }

    public function forConference(int $conference): array
    {
        return DB::table('registration_events')->where('conference_id',$conference)->get(['id','actor_id','operation','created_at'])
            ->map(fn($row)=>['id'=>$row->id,'actor_id'=>$row->actor_id,'operation'=>$row->operation,'created_at'=>$row->created_at,'result'=>'recorded'])->all();
    }
}
