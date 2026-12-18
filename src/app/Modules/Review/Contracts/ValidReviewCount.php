<?php

namespace App\Modules\Review\Contracts;

use App\Modules\Conference\Contracts\SubmissionConference;
use App\Modules\Submission\Contracts\AssignmentCandidate;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class ValidReviewCount
{
    public function __construct(private SubmissionConference $conference, private AssignmentCandidate $paper) {}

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
}
