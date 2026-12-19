<?php

namespace App\Modules\Review\Application;

use App\Modules\Conference\Contracts\SubmissionConference;
use App\Modules\Conference\Contracts\ReviewMinimumChanging;
use App\Modules\Identity\Contracts\ScientificAccess;
use App\Modules\Submission\Contracts\AssignmentCandidate;
use App\Modules\Submission\Contracts\PaperWithdrawn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class ReviewWorkflow
{
    public function __construct(private SubmissionConference $conference, private ScientificAccess $identity,
        private AssignmentCandidate $papers) {}

    public function guardMinimum(ReviewMinimumChanging $event): void
    {
        abort_if(DB::table('review_assignments')->where('conference_id',$event->conference)->exists(),409);
    }

    public function grant(int $actor, int $conference, int $user, int $capacity, ?string $reason = null): int
    {
        return DB::transaction(function () use ($actor, $conference, $user, $capacity, $reason): int {
            $this->conference->published($conference, true, 'review');
            $id = $this->identity->grantReviewer($actor, $conference, $user, $capacity, $reason);
            $active = DB::table('review_assignments')->where('conference_id', $conference)->where('reviewer_id', $id)
                ->whereIn('state', ['invited', 'accepted', 'submitted', 'suspended'])->where(function ($query) {
                    $query->where('state', '<>', 'invited')->orWhere('expires_at', '>', now());
                })->count();
            abort_if($active > $capacity, 409);
            $this->record($actor, $conference, null, 'reviewer_granted', "Reviewer membership $id".($reason ? ": $reason" : ""));
            return $id;
        }, 3);
    }

    public function assess(int $actor, int $conference, int $paper, int $reviewer, array $data): string
    {
        return DB::transaction(function () use ($actor, $conference, $paper, $reviewer, $data): string {
            $policy = $this->conference->published($conference, true, 'review');
            $candidate = $this->chairCandidate($actor, $conference, $paper);
            $member = $this->identity->reviewer($conference, $reviewer, true);
            $outcome = $data['outcome'];
            $identity = $data['identity_relation'] ?? 'unknown';
            $affiliation = $data['affiliation_relation'] ?? 'unknown';
            $collaboration = $data['collaboration_relation'] ?? 'unknown';
            $last = $data['last_collaboration'] ?? null;
            $recent = $last && Carbon::parse($last)->gte(now()->subMonthsNoOverflow($policy['conflict_months'])->startOfDay());
            if ($member->user_id === $candidate['corresponding_id'] || $member->user_id === $actor ||
                $this->identity->sharesActiveOrganization($member->user_id, $candidate['corresponding_id']) ||
                $identity === 'same' || $affiliation === 'shared' || $recent) {
                $outcome = 'active';
            } elseif ($outcome === 'clear' && ! ($data['identity_checked'] && $data['affiliation_checked'] && $data['collaboration_checked'] &&
                $identity === 'distinct' && $affiliation === 'distinct' &&
                ($collaboration === 'none' || ($collaboration === 'previous' && $last)))) {
                $outcome = 'suspected';
            }
            DB::table('review_conflicts')->insert([
                'conference_id' => $conference, 'paper_id' => $paper, 'reviewer_id' => $reviewer,
                'actor_id' => $actor, 'outcome' => $outcome, 'reason' => $data['reason'],
                'identity_checked' => $data['identity_checked'], 'affiliation_checked' => $data['affiliation_checked'],
                'collaboration_checked' => $data['collaboration_checked'], 'months' => $policy['conflict_months'], 'last_collaboration' => $last,
                'identity_relation' => $identity, 'affiliation_relation' => $affiliation, 'collaboration_relation' => $collaboration, 'created_at' => now(),
            ]);
            if ($outcome !== 'clear') {
                DB::table('review_assignments')->where('conference_id', $conference)->where('paper_id', $paper)
                    ->where('reviewer_id', $reviewer)->whereIn('state', ['invited', 'accepted', 'submitted'])
                    ->update(['state' => 'suspended', 'updated_at' => now()]);
            }
            $this->record($actor, $conference, null, 'conflict_'.$outcome, $data['reason']);
            return $outcome;
        }, 3);
    }

    public function invite(int $actor, int $conference, int $paper, int $reviewer, string $expiration): int
    {
        return DB::transaction(function () use ($actor, $conference, $paper, $reviewer, $expiration): int {
            $policy = $this->conference->published($conference, true, 'review');
            $candidate = $this->chairCandidate($actor, $conference, $paper);
            abort_unless(in_array($candidate['status'], ['screened','under_review','decision_pending'], true), 409);
            $member = $this->identity->reviewer($conference, $reviewer, true);
            abort_if($member->user_id === $candidate['corresponding_id'] || $member->user_id === $actor ||
                $this->identity->sharesActiveOrganization($member->user_id, $candidate['corresponding_id']), 409);
            $expiry = Carbon::parse($expiration)->utc();
            abort_unless($expiry->isFuture(), 422);
            $assessment = DB::table('review_conflicts')->where('conference_id', $conference)->where('paper_id', $paper)
                ->where('reviewer_id', $reviewer)->orderByDesc('id')->first();
            abort_unless($assessment?->outcome === 'clear' && $assessment->months === $policy['conflict_months'], 409);
            $active = DB::table('review_assignments')->where('conference_id', $conference)->where('reviewer_id', $reviewer);
            $expired = (clone $active)->where('state', 'invited')->where('expires_at', '<=', now())->pluck('id');
            foreach ($expired as $id) {
                $this->transition($actor, $conference, $id, 'expired');
            }
            $active->whereIn('state', ['invited', 'accepted', 'submitted', 'suspended']);
            abort_if((clone $active)->where('paper_id', $paper)->exists() || $active->count() >= $member->capacity, 409);
            $id = DB::table('review_assignments')->insertGetId([
                'conference_id' => $conference, 'paper_id' => $paper, 'version_id' => $candidate['version_id'], 'reviewer_id' => $reviewer,
                'state' => 'invited', 'expires_at' => $expiry, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->papers->beginReview($conference, $paper);
            $this->record($actor, $conference, $id, 'invited');
            return $id;
        }, 3);
    }

    public function inbox(int $actor): array
    {
        return DB::table('review_assignments')->whereIn('reviewer_id', $this->identity->reviewersFor($actor))
            ->orderByDesc('id')->get(['id', 'conference_id', 'state', 'expires_at'])->map(function ($row) {
                if ($row->state === 'invited' && Carbon::parse($row->expires_at)->isPast()) {
                    $row->state = 'expired';
                }
                return $row;
            })->all();
    }

    public function respond(int $actor, int $id, bool $accept): void
    {
        DB::transaction(function () use ($actor, $id, $accept): void {
            $row = $this->ownLocked($actor, $id);
            abort_unless($row->state === 'invited' && Carbon::parse($row->expires_at)->isFuture(), 409);
            $this->candidate($row);
            $this->transition($actor, $row->conference_id, $id, $accept ? 'accepted' : 'declined');
            if ($accept) {
                DB::table('review_assignments')->where('id', $id)->update(['accepted_at' => now()]);
            }
        }, 3);
    }

    public function detail(int $actor, int $id): array
    {
        return DB::transaction(function () use ($actor, $id): array {
            $row = $this->ownLocked($actor, $id);
            abort_unless(in_array($row->state, ['accepted', 'submitted'], true), 404);
            abort_unless($this->conference->published($row->conference_id, true, 'review')['allowed'], 404);
            $candidate = $this->candidate($row);
            return ['id' => $row->id, 'state' => $row->state, 'title' => $candidate['title'], 'abstract' => $candidate['abstract']];
        }, 3);
    }

    public function file(int $actor, int $id): StreamedResponse
    {
        return DB::transaction(function () use ($actor, $id): StreamedResponse {
            $row = $this->ownLocked($actor, $id);
            abort_unless(in_array($row->state, ['accepted', 'submitted'], true), 404);
            abort_unless($this->conference->published($row->conference_id, true, 'review')['allowed'], 404);
            $this->candidate($row);
            return $this->papers->download($row->conference_id, $row->paper_id, $row->version_id);
        }, 3);
    }

    public function submit(int $actor, int $id, array $data): void
    {
        DB::transaction(function () use ($actor, $id, $data): void {
            $row = $this->ownLocked($actor, $id);
            $policy = $this->conference->published($row->conference_id, true, 'review');
            abort_unless($row->state === 'accepted' && $policy['allowed'], 409);
            $this->candidate($row);
            DB::table('reviews')->insert([
                'conference_id' => $row->conference_id, 'assignment_id' => $id,
                'policy_version_id' => $policy['policy_version_id'], 'quality' => $data['quality'],
                'originality' => $data['originality'], 'comment' => $data['comment'], 'submitted_at' => now(),
            ]);
            $this->transition($actor, $row->conference_id, $id, 'submitted');
        }, 3);
    }

    public function report(int $actor, int $id, string $kind, string $reason): void
    {
        DB::transaction(function () use ($actor, $id, $kind, $reason): void {
            $row = $this->ownLocked($actor, $id);
            abort_unless(in_array($row->state, ['accepted', 'submitted'], true), 409);
            if ($kind === 'disclosure') {
                $this->papers->flagForRevision($row->conference_id, $row->paper_id, $row->version_id, $actor, $reason);
                $this->record($actor, $row->conference_id, $id, 'disclosure_report', $reason);
                $this->cancelPaperAssignments($row->conference_id, $row->paper_id, $actor, 'Identity disclosure reported');
            } else {
                DB::table('review_conflicts')->insert([
                    'conference_id' => $row->conference_id, 'paper_id' => $row->paper_id, 'reviewer_id' => $row->reviewer_id,
                    'actor_id' => $actor, 'outcome' => 'suspected', 'reason' => $reason, 'months' => 36,
                    'identity_checked' => false, 'affiliation_checked' => false, 'collaboration_checked' => false, 'created_at' => now(),
                ]);
                $this->transition($actor, $row->conference_id, $id, 'suspended', $kind.': '.$reason);
            }
        }, 3);
    }

    public function chairView(int $actor, int $conference, int $paper): array
    {
        return DB::transaction(function () use ($actor, $conference, $paper): array {
            $this->conference->published($conference, true, 'review');
            $candidate = $this->chairCandidate($actor, $conference, $paper);
            $assignments = DB::table('review_assignments')->where('conference_id', $conference)->where('paper_id', $paper)
                ->get(['id', 'reviewer_id', 'state', 'expires_at']);
            return ['title' => $candidate['title'], 'assignments' => $assignments,
                'assessments' => DB::table('review_conflicts')->where('conference_id', $conference)->where('paper_id', $paper)
                    ->orderByDesc('id')->get(['reviewer_id','outcome','reason','created_at']),
                'valid' => DB::table('review_assignments')->where('conference_id', $conference)->where('paper_id', $paper)
                    ->where('version_id', $candidate['version_id'])->where('state', 'submitted')
                    ->whereExists(fn ($q) => $q->selectRaw('1')->from('reviews')->whereColumn('reviews.assignment_id', 'review_assignments.id'))->count()];
        }, 3);
    }

    public function cancel(int $actor, int $conference, int $paper, int $id, string $reason): void
    {
        DB::transaction(function () use ($actor, $conference, $paper, $id, $reason): void {
            $this->conference->published($conference, true, 'review');
            $this->chairCandidate($actor, $conference, $paper);
            $row = DB::table('review_assignments')->where('conference_id', $conference)->where('paper_id', $paper)->lockForUpdate()->find($id);
            abort_unless($row && in_array($row->state, ['invited', 'accepted', 'submitted', 'suspended'], true), 404);
            $this->transition($actor, $conference, $id, 'cancelled', $reason);
        }, 3);
    }

    public function resume(int $actor, int $conference, int $paper, int $id, string $reason): void
    {
        DB::transaction(function () use ($actor, $conference, $paper, $id, $reason): void {
            $policy = $this->conference->published($conference, true, 'review');
            $candidate = $this->chairCandidate($actor, $conference, $paper);
            $row = DB::table('review_assignments')->where('conference_id', $conference)->where('paper_id', $paper)->lockForUpdate()->find($id);
            abort_unless($row && $row->state === 'suspended' && $row->version_id === $candidate['version_id'], 409);
            $member = $this->identity->reviewer($conference, $row->reviewer_id, true);
            $assessment = DB::table('review_conflicts')->where('conference_id', $conference)->where('paper_id', $paper)
                ->where('reviewer_id', $row->reviewer_id)->orderByDesc('id')->first();
            abort_unless($assessment?->outcome === 'clear' && $assessment->months === $policy['conflict_months'] && $member->user_id !== $candidate['corresponding_id'] &&
                ! $this->identity->sharesActiveOrganization($member->user_id, $candidate['corresponding_id']), 409);
            $state = DB::table('reviews')->where('assignment_id', $id)->exists() ? 'submitted' :
                ($row->accepted_at ? 'accepted' : (Carbon::parse($row->expires_at)->isFuture() ? 'invited' : 'expired'));
            $this->transition($actor, $conference, $id, $state, $reason);
        }, 3);
    }

    public function revoke(int $actor, int $conference, int $reviewer): void
    {
        DB::transaction(function () use ($actor, $conference, $reviewer): void {
            $this->conference->published($conference, true, 'review');
            $this->identity->revokeReviewer($actor, $conference, $reviewer);
            $ids = DB::table('review_assignments')->where('conference_id', $conference)->where('reviewer_id', $reviewer)
                ->whereIn('state', ['invited', 'accepted', 'submitted', 'suspended'])->lockForUpdate()->pluck('id');
            foreach ($ids as $id) {
                $this->transition($actor, $conference, $id, 'cancelled', 'Reviewer membership revoked');
            }
            $this->record($actor, $conference, null, 'reviewer_revoked', "Reviewer membership $reviewer");
        }, 3);
    }

    public function withdrawn(PaperWithdrawn $event): void
    {
        $this->cancelPaperAssignments($event->conference, $event->paper, $event->actor, 'Paper withdrawn');
    }

    private function cancelPaperAssignments(int $conference, int $paper, int $actor, string $reason): void
    {
        $ids = DB::table('review_assignments')->where('conference_id', $conference)->where('paper_id', $paper)
            ->whereIn('state', ['invited', 'accepted', 'submitted', 'suspended'])->lockForUpdate()->pluck('id');
        foreach ($ids as $id) {
            $this->transition($actor, $conference, $id, 'cancelled', $reason);
        }
    }

    public function inspectIdentities(int $actor, int $conference, int $paper, int $reviewer, string $reason): array
    {
        return DB::transaction(function () use ($actor, $conference, $paper, $reviewer, $reason): array {
            $this->conference->published($conference, true, 'review');
            $this->chairCandidate($actor, $conference, $paper);
            abort_unless($this->identity->scopes($actor, $conference, true)->containsStrict(null), 404);
            $member = $this->identity->reviewer($conference, $reviewer, true);
            $this->record($actor, $conference, null, 'identity_inspection', $reason);
            return ['authors' => $this->papers->authorIdentities($conference, $paper),
                'reviewer' => $this->identity->lockActiveName($member->user_id)];
        }, 3);
    }

    private function chairCandidate(int $actor, int $conference, int $paper): array
    {
        $this->identity->lockActiveName($actor);
        $scopes = $this->identity->scopes($actor, $conference, true);
        abort_if($scopes->isEmpty(), 404);
        $candidate = $this->papers->forConference($conference, $paper, true);
        $ownAssignment = DB::table('review_assignments')->where('conference_id', $conference)->where('paper_id', $paper)
            ->whereIn('reviewer_id', $this->identity->reviewersFor($actor))->exists();
        abort_unless($candidate && ! $ownAssignment && $candidate['corresponding_id'] !== $actor &&
            ($scopes->containsStrict(null) || $scopes->contains($candidate['track_id'])), 404);
        return $candidate;
    }

    private function ownLocked(int $actor, int $id): object
    {
        $row = DB::table('review_assignments')->whereIn('reviewer_id', $this->identity->reviewersFor($actor))->find($id);
        abort_unless($row, 404);
        $this->conference->published($row->conference_id, true, 'review');
        $member = $this->identity->reviewer($row->conference_id, $row->reviewer_id, true);
        abort_unless($member->user_id === $actor, 404);
        return DB::table('review_assignments')->lockForUpdate()->find($id);
    }

    private function candidate(object $row): array
    {
        $candidate = $this->papers->forConference($row->conference_id, $row->paper_id, true);
        abort_unless($candidate && $candidate['version_id'] === $row->version_id, 404);
        return $candidate;
    }

    private function transition(int $actor, int $conference, int $id, string $state, ?string $reason = null): void
    {
        DB::table('review_assignments')->where('conference_id', $conference)->where('id', $id)
            ->update(['state' => $state, 'updated_at' => now()]);
        $this->record($actor, $conference, $id, $state, $reason);
    }

    private function record(int $actor, int $conference, ?int $assignment, string $operation, ?string $reason = null): void
    {
        DB::table('review_events')->insert(['actor_id' => $actor, 'conference_id' => $conference,
            'assignment_id' => $assignment, 'operation' => $operation, 'reason' => $reason, 'created_at' => now()]);
    }
}
