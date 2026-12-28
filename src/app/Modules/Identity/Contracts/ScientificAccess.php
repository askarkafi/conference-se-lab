<?php

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Infrastructure\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ScientificAccess
{
    public function __construct(private readonly ConferencePermissions $permissions) {}
    public function lockActiveName(int $id): string
    {
        return User::query()->where('active', true)->sharedLock()->findOrFail($id)->name;
    }

    public function chairConferences(int $actor): array
    {
        return DB::table('conference_scientific_roles')->where('user_id', $actor)
            ->whereNull('track_id')->whereNull('revoked_at')->pluck('conference_id')->all();
    }

    /** A null track grants conference-wide scientific authority. */
    public function scopes(int $actor, int $conference, bool $locked = false): Collection
    {
        $roles = DB::table('conference_scientific_roles')->where('user_id', $actor)
            ->where('conference_id', $conference)->whereNull('revoked_at');

        return ($locked ? $roles->sharedLock() : $roles)->pluck('track_id');
    }

    public function grantReviewer(int $actor, int $conference, int $user, int $capacity, ?string $reason = null): int
    {
        $this->lockActiveName($actor);
        $this->lockActiveName($user);
        abort_unless($actor !== $user && ($this->scopes($actor, $conference, true)->containsStrict(null) || $this->permissions->has($actor,$conference,'delegate',true)), 404);
        abort_unless($capacity > 0 && $capacity <= 65535, 422);
        $existing = DB::table('conference_reviewers')->where('conference_id', $conference)->where('user_id', $user)->lockForUpdate()->first();
        if ($existing !== null) {
            if ($reason === null || trim($reason) === '') {
                throw ValidationException::withMessages(['reason'=>__('reviews.capacity_reason_required')])->errorBag('reviewerGrant');
            }
            DB::table('conference_reviewers')->where('id', $existing->id)->update(['capacity' => $capacity, 'revoked_at' => null]);
            return $existing->id;
        }
        return DB::table('conference_reviewers')->insertGetId(['conference_id' => $conference, 'user_id' => $user, 'capacity' => $capacity]);
    }

    public function reviewer(int $conference, int $id, bool $locked = false): object
    {
        $query = DB::table('conference_reviewers')->where('conference_id', $conference)->whereNull('revoked_at')->where('id', $id);
        $member = ($locked ? $query->lockForUpdate() : $query)->first();
        abort_unless($member !== null, 404);
        $this->lockActiveName($member->user_id);
        return $member;
    }

    public function sharesActiveOrganization(int $first, int $second): bool
    {
        $organizations = DB::table('organization_memberships')->where('user_id', $first)->whereNull('revoked_at')->pluck('organization_id');
        return DB::table('organization_memberships')->where('user_id', $second)->whereNull('revoked_at')
            ->whereIn('organization_id', $organizations)->exists();
    }

    public function revokeReviewer(int $actor, int $conference, int $reviewer): void
    {
        $this->lockActiveName($actor);
        $member = $this->reviewer($conference, $reviewer, true);
        abort_unless($actor !== $member->user_id && ($this->scopes($actor, $conference, true)->containsStrict(null) || $this->permissions->has($actor,$conference,'delegate',true)), 404);
        DB::table('conference_reviewers')->where('id', $reviewer)->update(['revoked_at' => now()]);
    }

    public function reviewersFor(int $user): array
    {
        return DB::table('conference_reviewers')->where('user_id', $user)->whereNull('revoked_at')->pluck('id')->all();
    }
}
