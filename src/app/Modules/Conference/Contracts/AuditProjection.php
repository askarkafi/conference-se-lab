<?php

namespace App\Modules\Conference\Contracts;

use Illuminate\Support\Facades\DB;

final class AuditProjection
{
    public function endDate(int $conference): ?\Illuminate\Support\Carbon
    {
        $record=\App\Modules\Conference\Infrastructure\Conference::findOrFail($conference);
        return $record->event_ends_at ? \Illuminate\Support\Carbon::parse($record->event_ends_at) : null;
    }

    public function lock(int $conference): void
    {
        \App\Modules\Conference\Infrastructure\Conference::lockForUpdate()->findOrFail($conference);
    }

    public function exists(int $conference): bool
    {
        return \App\Modules\Conference\Infrastructure\Conference::whereKey($conference)->exists();
    }

    public function forConference(int $conference): array
    {
        return DB::table('conference_policy_versions')->where('conference_id',$conference)->get(['id','changed_by as actor_id','created_at'])->map(fn($row)=>['id'=>$row->id,'actor_id'=>$row->actor_id,'operation'=>'policy_version','created_at'=>$row->created_at,'result'=>'success'])->all();
    }
}
