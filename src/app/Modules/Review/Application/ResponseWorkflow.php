<?php

namespace App\Modules\Review\Application;

use App\Modules\Conference\Contracts\SubmissionConference;
use App\Modules\Identity\Contracts\ScientificAccess;
use App\Modules\Submission\Contracts\DecisionPaper;
use App\Modules\Review\Contracts\ValidReviewCount;
use Illuminate\Support\Facades\DB;

final readonly class ResponseWorkflow
{
    public function __construct(private SubmissionConference $conference,private ScientificAccess $identity,private DecisionPaper $papers,private ValidReviewCount $reviews) {}
    public function release(int $actor,int $conference,int $paper,int $assignment,string $comment): void
    {
        DB::transaction(function () use ($actor,$conference,$paper,$assignment,$comment): void {
            $policy=$this->conference->published($conference,true,'response');
            $record=$this->papers->lock($conference,$paper);
            abort_unless($this->identity->scopes($actor,$conference,true)->containsStrict(null) && $record['author_id']!==$actor && ! $this->reviews->isReviewer($actor,$conference,$paper),404);
            abort_unless($policy['response_enabled'],409);
            $row=DB::table('review_assignments')->where('conference_id',$conference)->where('paper_id',$paper)->where('state','submitted')->find($assignment);
            abort_unless($row,404);
            DB::table('review_comment_publications')->insertOrIgnore(['conference_id'=>$conference,'paper_id'=>$paper,'assignment_id'=>$assignment,'actor_id'=>$actor,'comment'=>$comment,'published_at'=>now()]);
        },3);
    }
    public function authorView(int $actor,int $conference,int $paper): array
    {
        return DB::transaction(function () use ($actor,$conference,$paper): array {
            $policy=$this->conference->published($conference,true,'response');
            $record=$this->papers->lock($conference,$paper);
            abort_unless($record['author_id']===$actor,404);
            return ['allowed'=>$policy['allowed'] && $policy['response_enabled'],'comments'=>DB::table('review_comment_publications')->where('conference_id',$conference)->where('paper_id',$paper)->get(['id','comment'])->all()];
        },3);
    }
    public function respond(int $actor,int $conference,int $paper,int $publication,string $response): void
    {
        DB::transaction(function () use ($actor,$conference,$paper,$publication,$response): void {
            $policy=$this->conference->published($conference,true,'response');
            $record=$this->papers->lock($conference,$paper);
            abort_unless($record['author_id']===$actor,404);
            abort_unless($policy['allowed'] && $policy['response_enabled'],409);
            $comment=DB::table('review_comment_publications')->where('conference_id',$conference)->where('paper_id',$paper)->find($publication);
            abort_unless($comment,404);
            DB::table('author_review_responses')->updateOrInsert(['publication_id'=>$publication],['actor_id'=>$actor,'conference_id'=>$conference,'policy_version_id'=>$policy['policy_version_id'],'response'=>$response,'created_at'=>now(),'updated_at'=>now()]);
        },3);
    }
}
