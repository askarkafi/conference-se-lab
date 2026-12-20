<?php

namespace App\Modules\Submission\Contracts;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class Retention
{
    public function candidates(int $conference): array
    {
        $result=[];
        foreach (['paper_versions','final_paper_versions'] as $table) {
            foreach (DB::table($table)->where('conference_id',$conference)->whereNull('content_deleted_at')->pluck('id') as $id) {
                $result[]=['kind'=>$table,'id'=>$id];
            }
        }
        return $result;
    }

    public function delete(int $conference,string $kind,int $id): void
    {
        if (!in_array($kind,['paper_versions','final_paper_versions'],true)) { throw new RuntimeException('Unexpected file kind'); }
        $record=DB::table($kind)->where('conference_id',$conference)->lockForUpdate()->find($id);
        if (!$record) { return; }
        $disk=Storage::disk('papers');
        if ($disk->exists($record->private_path) && !$disk->delete($record->private_path)) { throw new RuntimeException('Private file deletion failed'); }
        DB::table($kind)->where('id',$id)->update(['content_deleted_at'=>now()]);
    }
}
