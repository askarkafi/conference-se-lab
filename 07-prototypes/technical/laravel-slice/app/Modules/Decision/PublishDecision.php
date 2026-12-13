<?php

namespace App\Modules\Decision;

use App\Modules\Access\SubmissionAccess;
use App\Modules\Notification\DeliverNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

final class PublishDecision
{
    // Fixture threshold for the experiment. Q-003 and BR-013 remain open.
    private const REQUIRED_REVIEWS = 2;

    public function __construct(private SubmissionAccess $access) {}

    public function publish(int $actor, int $conference, int $submission): string
    {
        return DB::transaction(function () use ($actor, $conference, $submission): string {
            abort_unless($this->access->role($actor, $conference) === 'chair', 404);
            $case = $this->access->submission($conference, $submission)->lockForUpdate()->first();
            abort_if($case === null, 404);

            $decision = DB::table('decisions')->where('conference_id', $conference)
                ->where('submission_id', $submission)->lockForUpdate()->first();
            abort_if($decision === null, 404);
            if ($decision->published_at !== null) {
                return 'already_published';
            }
            $currentReviews = DB::table('reviews')->where('conference_id', $conference)->where('submission_id', $submission)
                ->where('valid', true)->lockForUpdate()->pluck('id');
            if ($currentReviews->count() < self::REQUIRED_REVIEWS) {
                return 'insufficient_reviews';
            }

            DB::table('decisions')->where('id', $decision->id)->update(['published_at' => now()]);
            $notice = DB::table('notices')->insertGetId([
                'decision_id' => $decision->id,
                'recipient_id' => $case->author_id,
            ]);
            Queue::connection('database')->push(new DeliverNotice((int) $notice), '', 'notifications');
            $this->audit($actor, $conference, $submission, 'decision_published');

            return 'published';
        }, attempts: 3);
    }

    public function invalidate(int $actor, int $conference, int $submission, int $review): void
    {
        DB::transaction(function () use ($actor, $conference, $submission, $review): void {
            abort_unless($this->access->role($actor, $conference) === 'chair', 404);
            $case = $this->access->submission($conference, $submission)->lockForUpdate()->first();
            abort_if($case === null, 404);
            $query = DB::table('reviews')->where('conference_id', $conference)
                ->where('submission_id', $submission)->where('id', $review);
            abort_unless($query->exists(), 404);
            if ($query->where('valid', true)->update(['valid' => false]) === 1) {
                $this->audit($actor, $conference, $submission, 'review_invalidated');
            }
        }, attempts: 3);
    }

    private function audit(int $actor, int $conference, int $submission, string $action): void
    {
        DB::table('audit_events')->insert([
            'conference_id' => $conference, 'actor_id' => $actor, 'submission_id' => $submission,
            'action' => $action, 'occurred_at' => now(),
        ]);
    }
}
