<?php

namespace App\Modules\Submission\Contracts;

use App\Modules\Submission\Application\PaperWorkflow;
use App\Modules\Submission\Infrastructure\Paper;
use Illuminate\Support\Facades\DB;

final readonly class AssignmentCandidate
{
    public function __construct(private PaperWorkflow $workflow) {}

    /** Review must authorize its own actor before reading this projection. */
    public function forConference(int $conference, int $id): ?array
    {
        $paper = Paper::where('conference_id', $conference)->where('status', 'screened')
            ->with('currentVersion')->find($id);
        $version = $paper?->currentVersion;
        if ($version === null || $this->workflow->flagged($version) ||
            ! DB::table('paper_screenings')->where('version_id', $version->id)->where('outcome', 'pass')->exists()) {
            return null;
        }

        return ['paper_id' => $paper->id, 'version_id' => $version->id, 'track_id' => $paper->track_id];
    }
}
