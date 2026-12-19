<?php

namespace App\Modules\Submission\Contracts;

use App\Modules\Submission\Application\PaperWorkflow;
use App\Modules\Submission\Infrastructure\Paper;
use Illuminate\Support\Facades\DB;
use App\Modules\Submission\Application\PrivatePdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class AssignmentCandidate
{
    public function __construct(private PaperWorkflow $workflow) {}

    /** Review must authorize its own actor before reading this projection. */
    public function forConference(int $conference, int $id, bool $locked = false): ?array
    {
        $query = Paper::where('conference_id', $conference)->whereIn('status', ['screened', 'under_review', 'decision_pending', 'accepted', 'rejected', 'final_submitted']);
        $paper = ($locked ? $query->lockForUpdate() : $query)->with('currentVersion')->find($id);
        $version = $paper?->currentVersion;
        if ($version === null || $this->workflow->flagged($version) ||
            ! DB::table('paper_screenings')->where('version_id', $version->id)->where('outcome', 'pass')->exists()) {
            return null;
        }

        return ['paper_id' => $paper->id, 'version_id' => $version->id, 'track_id' => $paper->track_id, 'corresponding_id' => $paper->corresponding_id,
            'status' => $paper->status, 'title' => $version->title, 'abstract' => $version->abstract];
    }
    public function beginReview(int $conference, int $id): void
    {
        Paper::where('conference_id', $conference)->whereKey($id)->where('status', 'screened')->update(['status' => 'under_review']);
    }

    public function authorIdentities(int $conference, int $id): array
    {
        $paper = Paper::where('conference_id', $conference)->findOrFail($id);
        return DB::table('paper_authors')->where('paper_id', $paper->id)->orderBy('position')->pluck('name')->all();
    }

    public function flagForRevision(int $conference, int $paper, int $version, int $actor, string $reason): void
    {
        $record = Paper::where('conference_id', $conference)->lockForUpdate()->findOrFail($paper);
        abort_unless($record->currentVersion()->firstOrFail()->id === $version, 409);
        DB::table('paper_screenings')->insert(['paper_id' => $paper, 'version_id' => $version,
            'actor_id' => $actor, 'outcome' => 'flag', 'reason' => mb_substr($reason, 0, 500), 'created_at' => now()]);
        if (in_array($record->status, ['screened','under_review','submitted','decision_pending'],true)) {
            $record->update(['status' => 'submitted']);
        }
    }

    public function download(int $conference, int $id, int $version): StreamedResponse
    {
        $candidate = $this->forConference($conference, $id, true);
        abort_unless($candidate !== null && $candidate['version_id'] === $version, 404);
        $record = Paper::findOrFail($id)->versions()->findOrFail($version);
        return PrivatePdf::download($record->private_path, $record->number);
    }
}
