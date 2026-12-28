<?php

namespace App\Modules\Registration\Contracts;

use Illuminate\Support\Facades\DB;

final class Admission
{
    public function confirmed(int $conference, int $registration, bool $lock = false): object
    {
        $query = DB::table('registrations')->where('conference_id', $conference)->where('id', $registration);
        $row = ($lock ? $query->lockForUpdate() : $query)->first(['id', 'user_id', 'state']);
        abort_unless($row, 404);
        abort_unless($row->state === 'confirmed', 409, __('extensions.invalid_registration'));

        return $row;
    }

    public function confirmedIds(int $conference): array
    {
        return DB::table('registrations')->where('conference_id', $conference)->where('state', 'confirmed')
            ->orderBy('id')->pluck('id')->all();
    }
}
