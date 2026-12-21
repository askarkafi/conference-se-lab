<?php

namespace App\Modules\Program\Contracts;

use Illuminate\Support\Facades\DB;

final class PublicProgram
{
    public function exists(int $conference): bool
    {
        return DB::table('program_publications')->where('conference_id',$conference)->exists();
    }
}
