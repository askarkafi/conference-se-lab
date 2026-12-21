<?php

namespace App\Modules\Conference\Contracts;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Contracts\OrganizationAccess;
use Illuminate\Support\Facades\DB;
use LogicException;

final readonly class RegistrationConference
{
    public function __construct(private OrganizationAccess $access) {}

    public function published(int $conference, bool $locked = false): array
    {
        if ($locked && DB::transactionLevel() === 0) { throw new LogicException('Registration requires a transaction.'); }
        $query = Conference::where('status','published');
        $record = ($locked ? $query->lockForUpdate() : $query)->findOrFail($conference);
        return ['title'=>$record->title,'starts_at'=>$record->event_starts_at,'timezone'=>$record->timezone];
    }

    public function publishedList(array $ids): array
    {
        return Conference::where('status','published')->whereIn('id',$ids)->orderBy('title')->get(['id','title'])->toArray();
    }

    public function manage(int $actor,int $conference): void
    {
        $record=Conference::where('created_by',$actor)->lockForUpdate()->findOrFail($conference);
        abort_unless($this->access->lockOrganizerAccess($actor,$record->organization_id),404);
    }
}
