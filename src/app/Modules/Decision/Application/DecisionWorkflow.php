<?php

namespace App\Modules\Decision\Application;

use App\Modules\Conference\Contracts\SubmissionConference;
use App\Modules\Identity\Contracts\ScientificAccess;
use App\Modules\Submission\Contracts\DecisionPaper;
use App\Modules\Review\Contracts\ValidReviewCount;
use App\Modules\Notification\Contracts\DecisionNotices;
use Illuminate\Support\Facades\DB;

final readonly class DecisionWorkflow
{
    public function __construct(private SubmissionConference $conference, private ScientificAccess $identity,
        private DecisionPaper $papers, private ValidReviewCount $reviews, private DecisionNotices $notices) {}

    public function chairView(int $actor, int $conference, int $paper): array
    {
        return DB::transaction(function () use ($actor,$conference,$paper): array {
            $policy = $this->conference->published($conference,true,'review');
            $record = $this->authorized($actor,$conference,$paper);
            $decision = $this->decision($conference,$paper);
            return ['paper'=>$record,'decision'=>$decision,'publication'=>$decision ? $this->latest($decision->id) : null,
                'valid'=>$this->reviews->forPaper($conference,$paper),'minimum'=>$policy['minimum_reviews'],'response_enabled'=>$policy['response_enabled'],
                'reviews'=>$this->reviews->details($conference,$paper),'withdrawal'=>$this->papers->withdrawalRequested($conference,$paper)];
        },3);
    }

    public function record(int $actor, int $conference, int $paper, string $outcome, string $reason): int
    {
        return DB::transaction(function () use ($actor,$conference,$paper,$outcome,$reason): int {
            $policy = $this->conference->published($conference,true,'review');
            $record = $this->authorized($actor,$conference,$paper);
            abort_unless(in_array($record['status'],['under_review','decision_pending'],true),409);
            abort_unless($this->reviews->forPaper($conference,$paper) >= $policy['minimum_reviews'],409);
            $existing=$this->decision($conference,$paper);
            abort_if($existing && $this->latest($existing->id),409);
            $data=['actor_id'=>$actor,'outcome'=>$outcome,'reason'=>$reason,'policy_version_id'=>$policy['policy_version_id'],'updated_at'=>now()];
            if ($existing) {
                DB::table('scientific_decisions')->where('id',$existing->id)->update($data);
                $id=$existing->id;
            } else {
                $id=DB::table('scientific_decisions')->insertGetId($data+['conference_id'=>$conference,'paper_id'=>$paper,'created_at'=>now()]);
            }
            $this->papers->change($conference,$paper,'decision_pending');
            $this->event($actor,$conference,$id,'internal_recorded');
            return $id;
        },3);
    }

    public function publish(int $actor, int $conference, int $paper): int
    {
        return DB::transaction(function () use ($actor,$conference,$paper): int {
            $policy=$this->conference->published($conference,true,'review');
            $record=$this->authorized($actor,$conference,$paper);
            $decision=$this->decision($conference,$paper);
            abort_unless($decision,404);
            $previous=$this->latest($decision->id);
            if ($previous) { return $previous->id; }
            abort_unless($record['status']==='decision_pending',409);
            $valid=$this->reviews->forPaper($conference,$paper);
            abort_unless($valid >= $policy['minimum_reviews'],409);
            return $this->publication($actor,$conference,$record,$decision,1,$decision->outcome,$decision->reason,$valid,$policy['policy_version_id']);
        },3);
    }

    public function correct(int $actor, int $conference, int $paper, int $expected, string $outcome, string $reason): int
    {
        return DB::transaction(function () use ($actor,$conference,$paper,$expected,$outcome,$reason): int {
            $policy=$this->conference->published($conference,true,'review');
            $record=$this->authorized($actor,$conference,$paper);
            $decision=$this->decision($conference,$paper);
            abort_unless($decision,404);
            $previous=$this->latest($decision->id);
            abort_unless($previous && $previous->id === $expected && in_array($record['status'],['accepted','rejected'],true),409);
            $valid=$this->reviews->forPaper($conference,$paper);
            abort_unless($valid >= $policy['minimum_reviews'],409);
            return $this->publication($actor,$conference,$record,$decision,$previous->version+1,$outcome,$reason,$valid,$policy['policy_version_id']);
        },3);
    }

    public function authorResult(int $actor, int $conference, int $paper): ?array
    {
        return DB::transaction(function () use ($actor,$conference,$paper): ?array {
            $this->conference->published($conference,true,'review');
            $record=$this->papers->lock($conference,$paper);
            abort_unless($record['author_id']===$actor,404);
            $decision=$this->decision($conference,$paper);
            $result=$decision ? $this->latest($decision->id) : null;
            return $result ? ['outcome'=>$result->outcome,'version'=>$result->version,'published_at'=>$result->published_at] : null;
        },3);
    }

    public function inbox(int $actor): array
    {
        $result=[];
        foreach ($this->notices->inbox($actor) as $notice) {
            $publication=DB::table('decision_publications')->where('conference_id',$notice->conference_id)->find($notice->publication_id);
            $decision=DB::table('scientific_decisions')->where('conference_id',$notice->conference_id)->find($publication->decision_id);
            $result[]=['conference'=>$notice->conference_id,'paper'=>$decision->paper_id,'version'=>$publication->version,'outcome'=>$publication->outcome];
        }
        return $result;
    }

    public function retry(int $actor,int $conference,int $paper): void
    {
        DB::transaction(function () use ($actor,$conference,$paper): void {
            $this->conference->published($conference,true,'review');
            $this->authorized($actor,$conference,$paper);
            $decision=$this->decision($conference,$paper);
            $latest=$decision ? $this->latest($decision->id) : null;
            abort_unless($latest,404);
            $this->notices->retry($conference,$latest->id);
            $this->event($actor,$conference,$decision->id,'notice_retry');
        },3);
    }

    private function publication(int $actor,int $conference,array $paper,object $decision,int $version,string $outcome,string $reason,int $valid,int $policy): int
    {
        $id=DB::table('decision_publications')->insertGetId(['conference_id'=>$conference,'decision_id'=>$decision->id,'version'=>$version,
            'actor_id'=>$actor,'policy_version_id'=>$policy,'outcome'=>$outcome,'reason'=>$reason,'valid_reviews'=>$valid,'published_at'=>now()]);
        $this->papers->change($conference,$paper['id'],$outcome);
        $this->notices->enqueue($conference,$id,$paper['author_id']);
        $this->event($actor,$conference,$decision->id,$version===1 ? 'published' : 'corrected');
        return $id;
    }
    private function authorized(int $actor,int $conference,int $paper): array
    {
        $this->identity->lockActiveName($actor);
        // Scientific chair is conference-wide; track chairs retain review/screening authority.
        abort_unless($this->identity->scopes($actor,$conference,true)->containsStrict(null),404);
        $record=$this->papers->lock($conference,$paper);
        abort_if($record['author_id']===$actor || $this->reviews->isReviewer($actor,$conference,$paper),404);
        return $record;
    }
    private function decision(int $conference,int $paper): ?object
    { return DB::table('scientific_decisions')->where('conference_id',$conference)->where('paper_id',$paper)->lockForUpdate()->first(); }
    private function latest(int $decision): ?object
    { return DB::table('decision_publications')->where('decision_id',$decision)->orderByDesc('version')->first(); }
    private function event(int $actor,int $conference,int $decision,string $operation): void
    { DB::table('decision_events')->insert(['conference_id'=>$conference,'decision_id'=>$decision,'actor_id'=>$actor,'operation'=>$operation,'created_at'=>now()]); }
}
