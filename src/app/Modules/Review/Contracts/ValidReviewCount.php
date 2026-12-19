<?php

namespace App\Modules\Review\Contracts;

use App\Modules\Conference\Contracts\SubmissionConference;
use App\Modules\Submission\Contracts\AssignmentCandidate;
use App\Modules\Identity\Contracts\ScientificAccess;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class ValidReviewCount
{
    public function __construct(private SubmissionConference $conference, private AssignmentCandidate $paper, private ScientificAccess $identity) {}

    /** Decision consumes the count inside its publication transaction. */
    public function forPaper(int $conference, int $paper): int
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Decision must acquire the scientific workflow lock in a transaction.');
        }
        $this->conference->published($conference, true, 'review');
        $candidate = $this->paper->forConference($conference, $paper, true);
        if ($candidate === null) {
            return 0;
        }
        return DB::table('review_assignments')->where('conference_id', $conference)->where('paper_id', $paper)
            ->where('version_id', $candidate['version_id'])->where('state', 'submitted')->whereExists(function ($query) {
                $query->selectRaw('1')->from('reviews')->whereColumn('reviews.assignment_id', 'review_assignments.id');
            })->count();
    }
    public function isReviewer(int $actor, int $conference, int $paper): bool
    {
        return DB::table('review_assignments')->where('conference_id',$conference)->where('paper_id',$paper)
            ->whereIn('reviewer_id',$this->identity->reviewersFor($actor))->exists();
    }

    public function details(int $conference, int $paper): array
    {
        $this->forPaper($conference, $paper);
        return DB::table('review_assignments')->join('reviews', 'reviews.assignment_id', '=', 'review_assignments.id')
            ->where('review_assignments.conference_id', $conference)->where('review_assignments.paper_id', $paper)
            ->where('review_assignments.state', 'submitted')->leftJoin('review_comment_publications','review_comment_publications.assignment_id','=','review_assignments.id')
            ->leftJoin('author_review_responses','author_review_responses.publication_id','=','review_comment_publications.id')
            ->get(['review_assignments.id as assignment_id','reviews.quality','reviews.originality','reviews.comment','reviews.submitted_at','author_review_responses.response'])->all();
    }
}
