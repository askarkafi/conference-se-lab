<?php

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Infrastructure\User;
use Illuminate\Support\Facades\DB;

final class ConferencePermissions
{
    public const PERMISSIONS = ['delegate', 'audit', 'export', 'retention', 'finance', 'attendance'];

    public function has(int $actor, int $conference, string $permission, bool $locked = false): bool
    {
        $account=User::whereKey($actor)->where('active',true);
        if (($locked ? $account->sharedLock() : $account)->first(['id']) === null) { return false; }
        $query = DB::table('conference_permissions')->where('conference_id',$conference)->where('user_id',$actor)
            ->where('permission',$permission)->whereNull('revoked_at');
        return ($locked ? $query->lockForUpdate() : $query)->first() !== null;
    }

    public function hasAnyConference(int $actor, string $permission): bool
    {
        return DB::table('conference_permissions')->where('user_id', $actor)
            ->where('permission', $permission)->whereNull('revoked_at')->exists();
    }

    public function conferences(int $actor, string $permission): array
    {
        return DB::table('conference_permissions')->where('user_id',$actor)->where('permission',$permission)->whereNull('revoked_at')->pluck('conference_id')->all();
    }

    /** The deployment operator supplies the authorized actor and another target. */
    public function provision(int $actor, int $conference, int $target, string $permission): void
    {
        abort_unless(in_array($permission,self::PERMISSIONS,true) && $actor !== $target,422);
        User::where('active',true)->findOrFail($actor);
        User::where('active',true)->findOrFail($target);
        DB::table('conference_permissions')->updateOrInsert(['conference_id'=>$conference,'user_id'=>$target,'permission'=>$permission],['revoked_at'=>null]);
        $this->audit($actor,$conference,'permission_provisioned','success',$target);
    }

    public function revokePermission(int $actor,int $conference,int $target,string $permission): void
    {
        abort_unless(in_array($permission,self::PERMISSIONS,true) && $actor!==$target,422);
        User::where('active',true)->findOrFail($actor);
        $query=DB::table('conference_permissions')->where('conference_id',$conference)->where('user_id',$target)->where('permission',$permission);
        abort_unless($query->lockForUpdate()->first(),404);
        $query->update(['revoked_at'=>now()]);
        $this->audit($actor,$conference,'permission_revoked','success',$target);
    }

    public function scientific(int $actor,int $conference,int $target,?int $track,bool $grant): void
    {
        abort_unless($this->has($actor,$conference,'delegate',true) && $actor!==$target,404);
        User::where('active',true)->findOrFail($target);
        $query=DB::table('conference_scientific_roles')->where('conference_id',$conference)->where('user_id',$target);
        $query=$track===null ? $query->whereNull('track_id') : $query->where('track_id',$track);
        $existing=$query->lockForUpdate()->first();
        if ($grant) {
            if ($existing) { $query->update(['revoked_at'=>null]); }
            else { DB::table('conference_scientific_roles')->insert(['conference_id'=>$conference,'user_id'=>$target,'track_id'=>$track]); }
        } else {
            abort_unless($existing,404);
            $query->update(['revoked_at'=>now()]);
        }
        $this->audit($actor,$conference,$grant?'scientific_role_granted':'scientific_role_revoked','success',$target);
    }

    public function reviewers(int $conference): array
    {
        return DB::table('conference_reviewers')->where('conference_id',$conference)->get(['id','user_id','capacity','revoked_at'])->all();
    }

    public function roles(int $conference): array
    {
        return DB::table('conference_scientific_roles')->where('conference_id',$conference)->get(['user_id','track_id','revoked_at'])->all();
    }

    public function audit(int $actor,?int $conference,string $operation,string $result,?int $subject=null): void
    {
        DB::table('identity_audit_events')->insert(['actor_id'=>$actor,'conference_id'=>$conference,'operation'=>$operation,
            'result'=>$result,'subject_id'=>$subject,'created_at'=>now()]);
    }
}
