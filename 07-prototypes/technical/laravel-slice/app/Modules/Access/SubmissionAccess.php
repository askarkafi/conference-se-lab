<?php

namespace App\Modules\Access;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class SubmissionAccess
{
    public function submission(int $conference, int $submission): Builder
    {
        return DB::table('submissions')->where('conference_id', $conference)->where('id', $submission);
    }

    public function role(int $actor, int $conference): ?string
    {
        return DB::table('memberships')->where('conference_id', $conference)
            ->where('user_id', $actor)->value('role');
    }

    public function forReader(int $actor, int $conference, int $submission): array
    {
        $role = $this->role($actor, $conference);
        $case = $this->submission($conference, $submission)->first();

        abort_unless($case !== null && $this->canRead($actor, $role, $case), 404);

        return [$case, $role];
    }

    public function visible(int $actor): Collection
    {
        return DB::table('submissions')->join('memberships', 'memberships.conference_id', '=', 'submissions.conference_id')
            ->where('memberships.user_id', $actor)
            ->select('submissions.*', 'memberships.role')->get()
            ->filter(fn (stdClass $row): bool => $this->canRead($actor, $row->role, $row))
            ->map(fn (stdClass $row): array => [
                'conference' => (int) $row->conference_id,
                'id' => (int) $row->id,
                'title' => $row->title,
            ]);
    }

    private function canRead(int $actor, ?string $role, stdClass $case): bool
    {
        return match ($role) {
            'chair' => true,
            'author' => (int) $case->author_id === $actor,
            'reviewer' => DB::table('reviews')->where('conference_id', $case->conference_id)
                ->where('submission_id', $case->id)->where('reviewer_id', $actor)->where('valid', true)->exists(),
            default => false,
        };
    }
}
