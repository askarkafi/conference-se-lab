<?php

namespace App\Modules\Conference\Contracts;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Conference\Infrastructure\ConferencePublication;
use Illuminate\Support\Facades\DB;
use LogicException;

final class SubmissionConference
{
    public function paperWindows(int $id, bool $initial, bool $final): array
    {
        Conference::where('status', 'published')->findOrFail($id, ['id']);
        $publication = ConferencePublication::query()->findOrFail($id, ['conference_id', 'policy_version_id']);
        $instant = now();

        return [
            'revision' => $initial && $publication->policy->windowDecision('submission', $instant)['allowed'],
            'final' => $final && $publication->policy->windowDecision('final', $instant)['allowed'],
        ];
    }

    public function published(int $id, bool $locked = false, string $stage = 'submission'): array
    {
        if ($locked && DB::transactionLevel() === 0) {
            throw new LogicException('Conference scheduling requires a transaction.');
        }
        $conferenceQuery = Conference::query()->where('status', 'published');
        $conference = ($locked ? $conferenceQuery->lockForUpdate() : $conferenceQuery)->findOrFail($id);
        $publication = ConferencePublication::query()->findOrFail($id);
        $snapshot = $publication->snapshot;
        $publishedTracks = collect($snapshot['track_options'] ?? [])->keyBy('id');
        $tracks = $conference->tracks()->where('active', true)->whereIn('id', $publishedTracks->keys())
            ->orderBy('id')->pluck('id')->map(fn (int $track) => $publishedTracks[$track])->values()->all();

        return [
            'title' => $snapshot['title'],
            'timezone' => $snapshot['timezone'],
            'tracks' => $tracks,
            'conflict_months' => (int) $publication->policy->conflict_months,
            'minimum_reviews' => (int) $publication->policy->minimum_reviews,
            'response_enabled' => $publication->policy->windows['response'] !== null,
            ...$publication->policy->windowDecision($stage, now()),
        ];
    }
}
