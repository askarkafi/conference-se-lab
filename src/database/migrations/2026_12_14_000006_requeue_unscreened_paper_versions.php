<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('papers')
            ->where('status', 'screened')
            ->whereExists(function (Builder $versions): void {
                $versions->selectRaw('1')->from('paper_versions')->whereColumn('paper_id', 'papers.id');
            })
            ->whereNotExists(function (Builder $results): void {
                $results->selectRaw('1')->from('paper_screenings')
                    ->whereColumn('paper_id', 'papers.id')->where('outcome', 'pass')
                    ->where('version_id', '=', function (Builder $latest): void {
                        $latest->select('id')->from('paper_versions')->whereColumn('paper_id', 'papers.id')
                            ->orderByDesc('number')->limit(1);
                    });
            })
            ->update(['status' => 'submitted']);
    }

    public function down(): void
    {
        // A successful screening of the current file is required to restore eligibility.
    }
};
