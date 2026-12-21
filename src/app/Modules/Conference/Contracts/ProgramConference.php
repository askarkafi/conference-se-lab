<?php

namespace App\Modules\Conference\Contracts;

use App\Modules\Conference\Application\ConferenceDates;
use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Conference\Infrastructure\ConferencePublication;
use App\Modules\Identity\Contracts\OrganizationAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class ProgramConference
{
    public function __construct(private OrganizationAccess $access) {}

    public function organizer(int $actor, int $conference): bool
    {
        $owned = Conference::where('created_by', $actor)->find($conference, ['organization_id']);
        return $owned !== null && $this->access->lockOrganizerAccess($actor, $owned->organization_id);
    }

    public function published(int $conference, bool $locked = false): array
    {
        if ($locked && DB::transactionLevel() === 0) {
            throw new LogicException('Program changes require a transaction.');
        }
        $query = Conference::where('status', 'published');
        ($locked ? $query->lockForUpdate() : $query)->findOrFail($conference);
        $publication=ConferencePublication::query();
        $snapshot = ($locked ? $publication->lockForUpdate() : $publication)->findOrFail($conference)->snapshot;
        return ['title'=>$snapshot['title'], 'timezone'=>$snapshot['timezone'],
            'start'=>Carbon::parse($snapshot['event_start'])->utc()->toDateTimeString(),
            'end'=>Carbon::parse($snapshot['event_end'])->utc()->toDateTimeString()];
    }

    public function sessionRange(array $conference, string $start, string $end): array
    {
        $range = ConferenceDates::pair($start, $end, $conference['timezone'], 'starts_at', 'ends_at');
        return [Carbon::parse($range['start'])->utc()->toDateTimeString(), Carbon::parse($range['end'])->utc()->toDateTimeString()];
    }
}
