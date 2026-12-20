<?php

namespace App\Modules\Identity\Contracts;

use Illuminate\Support\Facades\DB;

final class AuditProjection
{
    public function expiredGlobal(string $before): array
    {
        return DB::table('identity_audit_events')->whereNull('conference_id')->where('created_at','<=',$before)->pluck('id')->all();
    }

    public function deleteGlobal(int $id): void
    {
        DB::table('identity_audit_events')->whereNull('conference_id')->where('id',$id)->delete();
    }

    public function expired(int $conference, string $before): array
    {
        return DB::table('identity_audit_events')->where('conference_id',$conference)->where('created_at','<=',$before)->pluck('id')->all();
    }

    public function deleteExpired(int $conference,int $id): void
    {
        DB::table('identity_audit_events')->where('conference_id',$conference)->where('id',$id)->delete();
    }

    public function forConference(int $conference): array
    {
        return DB::table('identity_audit_events')->where('conference_id',$conference)->get(['id','actor_id','operation','created_at', 'result'])->map(fn($row)=>['id'=>$row->id,'actor_id'=>$row->actor_id,'operation'=>$row->operation,'created_at'=>$row->created_at,'result'=>$row->result??'recorded'])->all();
    }
}
