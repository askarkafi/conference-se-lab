<?php

namespace App\Modules\Decision\Contracts;

use App\Modules\Identity\Contracts\ScientificAccess;
use App\Modules\Review\Contracts\ValidReviewCount;
use Illuminate\Support\Facades\DB;

final readonly class PublishedPapers
{
    public function __construct(private ScientificAccess $accounts, private ValidReviewCount $reviews) {}

    public function chairsConferences(int $actor): array
    {
        return $this->accounts->chairConferences($actor);
    }

    /** Return only ids with a current public acceptance, never internal decisions. */
    public function forChair(int $actor, int $conference): array
    {
        $this->accounts->lockActiveName($actor);
        abort_unless($this->accounts->scopes($actor, $conference, true)->containsStrict(null), 404);

        return DB::table('scientific_decisions as d')
            ->join('decision_publications as pub', 'pub.decision_id', '=', 'd.id')
            ->where('d.conference_id', $conference)->where('pub.conference_id', $conference)
            ->where('pub.outcome', 'accepted')
            ->whereNotExists(function ($query) {
                $query->from('decision_publications as newer')->whereColumn('newer.decision_id', 'd.id')
                    ->whereColumn('newer.version', '>', 'pub.version');
            })->orderBy('d.paper_id')->lockForUpdate()->pluck('d.paper_id')
            ->reject(fn (int $id) => $this->reviews->isReviewer($actor, $conference, $id))->all();
    }
}
