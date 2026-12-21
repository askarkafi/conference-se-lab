<?php

namespace App\Modules\Decision\Contracts;

use App\Modules\Submission\Contracts\DecisionPaper;
use Illuminate\Support\Facades\DB;

final readonly class ProgramAcceptance
{
    public function __construct(private DecisionPaper $papers) {}

    public function accepted(int $conference): array
    {
        $results = [];
        foreach (DB::table('scientific_decisions')->where('conference_id', $conference)->orderBy('paper_id')->lockForUpdate()->get(['id','paper_id']) as $decision) {
            $publication = $this->latest($conference, $decision->id);
            if ($publication?->outcome !== 'accepted') { continue; }
            $paper = $this->papers->lock($conference, $decision->paper_id);
            if (in_array($paper['status'], ['accepted','final_submitted'], true)) {
                $results[] = ['id'=>$paper['id'],'title'=>$paper['title'],'author_id'=>$paper['author_id']];
            }
        }
        return $results;
    }

    public function paper(int $conference, int $paper): array
    {
        $record = $this->papers->lock($conference, $paper);
        $decision = DB::table('scientific_decisions')->where('conference_id',$conference)->where('paper_id',$paper)->lockForUpdate()->first();
        abort_unless($decision && $this->latest($conference, $decision->id)?->outcome === 'accepted' &&
            in_array($record['status'], ['accepted','final_submitted'], true), 409, __('program.invalid_paper'));
        return ['id'=>$record['id'], 'title'=>$record['title'], 'author_id'=>$record['author_id']];
    }

    private function latest(int $conference, int $decision): ?object
    {
        return DB::table('decision_publications')->where('conference_id',$conference)->where('decision_id',$decision)->orderByDesc('version')->lockForUpdate()->first();
    }
}
