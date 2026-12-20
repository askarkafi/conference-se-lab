<?php

namespace App\Modules\Review\Contracts;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class Retention
{
    public function candidates(int $conference): array
    {
        $result=[];
        foreach (['reviews','review_comment_publications','author_review_responses'] as $table) {
            foreach (DB::table($table)->where('conference_id',$conference)->whereNull('content_deleted_at')->pluck('id') as $id) {
                $result[]=['kind'=>$table,'id'=>$id];
            }
        }
        return $result;
    }

    public function delete(int $conference,string $kind,int $id): void
    {
        $fields=['reviews'=>'comment','review_comment_publications'=>'comment','author_review_responses'=>'response'];
        if (!isset($fields[$kind])) { throw new RuntimeException('Unexpected review content kind'); }
        DB::table($kind)->where('conference_id',$conference)->where('id',$id)->update([$fields[$kind]=>'', 'content_deleted_at'=>now()]);
    }
}
