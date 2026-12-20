<?php

namespace App\Modules\Conference\Application;

use App\Modules\Conference\Infrastructure\Conference;
use App\Modules\Identity\Contracts\ConferencePermissions;
use Illuminate\Support\Facades\DB;

final readonly class ConferenceAdministration
{
    public function __construct(private ConferencePermissions $permissions) {}

    public function roles(int $actor,int $conference): array
    {
        abort_unless($this->permissions->has($actor,$conference,'delegate'),404);
        $record=Conference::findOrFail($conference);
        return ['title'=>$record->title,'tracks'=>$record->tracks()->get(['id','title']),'roles'=>$this->permissions->roles($conference),'reviewers'=>$this->permissions->reviewers($conference)];
    }

    public function scientific(int $actor,int $conference,int $target,?int $track,bool $grant): void
    {
        DB::transaction(function () use ($actor,$conference,$target,$track,$grant): void {
            $record=Conference::lockForUpdate()->findOrFail($conference);
            abort_unless($this->permissions->has($actor,$conference,'delegate',true),404);
            if ($track !== null) { $record->tracks()->findOrFail($track); }
            $this->permissions->scientific($actor,$conference,$target,$track,$grant);
        },3);
    }
}
