<?php

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Infrastructure\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ScientificAccess
{
    public function lockActiveName(int $id): string
    {
        return User::query()->where('active', true)->sharedLock()->findOrFail($id)->name;
    }

    /** A null track grants conference-wide scientific authority. */
    public function scopes(int $actor, int $conference, bool $locked = false): Collection
    {
        $roles = DB::table('conference_scientific_roles')->where('user_id', $actor)
            ->where('conference_id', $conference)->whereNull('revoked_at');

        return ($locked ? $roles->sharedLock() : $roles)->pluck('track_id');
    }
}
