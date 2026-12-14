<?php

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Infrastructure\Organization;
use App\Modules\Identity\Infrastructure\OrganizationMembership;
use App\Modules\Identity\Infrastructure\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

final class OrganizationAccess
{
    /** @return Collection<int, array{id:int, name:string}> */
    public function allowedOrganizations(int $actorId): Collection
    {
        return $this->eligibleFor($actorId)->orderBy('name')->get(['id', 'name'])
            ->map(fn (Organization $organization) => ['id' => $organization->id, 'name' => $organization->name]);
    }

    public function canOrganize(int $actorId, int $organizationId): bool
    {
        return $this->eligibleFor($actorId)->whereKey($organizationId)->exists();
    }

    public function lockOrganizerAccess(int $actorId, int $organizationId): bool
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('A transaction is required to lock organizer access.');
        }

        $actor = User::query()->sharedLock()->find($actorId);
        $organization = Organization::query()->sharedLock()->find($organizationId);
        if (! $actor?->active || ! $organization?->active) {
            return false;
        }

        $membership = OrganizationMembership::query()->where('organization_id', $organizationId)
            ->where('user_id', $actorId)->lockForUpdate()->first();

        return $membership?->role === 'organizer' && $membership->revoked_at === null;
    }

    private function eligibleFor(int $actorId): Builder
    {
        return Organization::query()->where('active', true)
            ->whereHas('memberships', fn (Builder $membership) => $membership
                ->where('user_id', $actorId)
                ->where('role', 'organizer')
                ->whereNull('revoked_at')
                ->whereHas('user', fn (Builder $user) => $user->where('active', true)));
    }
}
