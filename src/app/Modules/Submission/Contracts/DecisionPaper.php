<?php

namespace App\Modules\Submission\Contracts;

use App\Modules\Submission\Infrastructure\Paper;
use Illuminate\Support\Facades\DB;

final class DecisionPaper
{
    public function lock(int $conference, int $paper): array
    {
        $record = Paper::where('conference_id', $conference)->lockForUpdate()->findOrFail($paper);
        return ['id' => $record->id, 'track_id' => $record->track_id, 'author_id' => $record->corresponding_id,
            'status' => $record->status, 'title' => $record->currentVersion()->firstOrFail()->title];
    }
    public function change(int $conference, int $paper, string $status): void
    {
        Paper::where('conference_id', $conference)->whereKey($paper)->update(['status' => $status]);
    }
    public function withdrawalRequested(int $conference, int $paper): bool
    {
        return DB::table('paper_withdrawal_requests')->where('conference_id', $conference)->where('paper_id', $paper)->where('state','pending')->exists();
    }
}
