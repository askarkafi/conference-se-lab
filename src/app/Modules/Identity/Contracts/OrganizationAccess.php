<?php

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Infrastructure\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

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
