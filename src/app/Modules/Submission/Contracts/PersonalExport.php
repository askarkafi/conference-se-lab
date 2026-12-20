<?php

namespace App\Modules\Submission\Contracts;

use Illuminate\Support\Facades\DB;

final class PersonalExport
{
    public function authors(int $conference): array
    {
        return DB::table('paper_authors')->join('papers','papers.id','=','paper_authors.paper_id')
            ->where('papers.conference_id',$conference)->orderBy('papers.id')->orderBy('paper_authors.position')
            ->get(['papers.id as paper_id','paper_authors.position','paper_authors.name'])->all();
    }
}
