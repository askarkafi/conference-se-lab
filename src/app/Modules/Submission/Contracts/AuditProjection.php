<?php

namespace App\Modules\Submission\Contracts;

use Illuminate\Support\Facades\DB;

final class AuditProjection
{
    public function forConference(int $conference): array
    {
        return DB::table('paper_screenings')->join('papers','papers.id','=','paper_screenings.paper_id')->where('papers.conference_id',$conference)->get(['paper_screenings.id','actor_id','outcome','paper_screenings.created_at'])->map(fn($row)=>['id'=>$row->id,'actor_id'=>$row->actor_id,'operation'=>'screening_'.$row->outcome,'created_at'=>$row->created_at,'result'=>'recorded'])->all();
    }
}
