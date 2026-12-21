<?php

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Infrastructure\User;

final class ProgramPresenter
{
    public function byEmail(string $email): array
    {
        $user = User::where('active', true)->where('email', $email)->lockForUpdate()->first();
        abort_unless($user, 422, __('program.invalid_presenter'));
        return ['id'=>$user->id, 'name'=>$user->name];
    }

    /** Serialize every scheduling operation for this globally identified account. */
    public function lock(int $id): void
    {
        User::query()->lockForUpdate()->findOrFail($id,['id']);
    }

    public function displayNames(array $ids): array
    {
        return User::whereIn('id',$ids)->pluck('name','id')->all();
    }

    public function name(int $id): string
    {
        $user = User::where('active', true)->sharedLock()->find($id);
        abort_unless($user, 422, __('program.invalid_presenter'));
        return $user->name;
    }
}
