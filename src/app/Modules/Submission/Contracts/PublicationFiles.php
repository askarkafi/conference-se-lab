<?php

namespace App\Modules\Submission\Contracts;

use App\Modules\Submission\Infrastructure\Paper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class PublicationFiles
{
    public function versionIds(int $actor, int $paper): array
    {
        $owned = Paper::where('corresponding_id', $actor)->findOrFail($paper);

        return DB::table('final_paper_versions')->where('conference_id', $owned->conference_id)
            ->where('paper_id', $owned->id)->pluck('id')->all();
    }

    public function latest(int $conference, int $paper): ?object
    {
        return DB::table('final_paper_versions')->where('conference_id', $conference)
            ->where('paper_id', $paper)->orderByDesc('number')->lockForUpdate()->first();
    }

    public function authorVersion(int $actor, int $conference, int $paper, int $version): object
    {
        $owned = Paper::where('corresponding_id', $actor)->where('conference_id', $conference)
            ->lockForUpdate()->findOrFail($paper);
        $current = $this->latest($conference, $paper);
        abort_unless($current && $current->id === $version, 409, __('extensions.stale'));
        return $current;
    }

    public function candidates(int $conference, array $accepted, int $actor): iterable
    {
        foreach (Paper::where('conference_id', $conference)->whereIn('id', $accepted)
            ->where('corresponding_id', '<>', $actor)->whereIn('status', ['accepted', 'final_submitted'])
            ->orderBy('id')->lockForUpdate()->get() as $paper) {
            $file = $this->latest($conference, $paper->id);
            yield [
                'id' => $paper->id, 'owner' => $paper->corresponding_id,
                'title' => $paper->currentVersion()->firstOrFail()->title,
                'file' => $file,
            ];
        }
    }

    public function permittedName(int $paper): string
    {
        return (string) DB::table('paper_authors')->where('paper_id', $paper)->where('position', 1)->value('name');
    }

    public function available(object $file): bool
    {
        return ! $file->content_deleted_at && Storage::disk('papers')->exists($file->private_path);
    }

    public function addVerified(\ZipArchive $zip, object $file, string $name): void
    {
        $path = Storage::disk('papers')->path($file->private_path);
        abort_unless(is_file($path) && hash_equals($file->file_sha256, hash_file('sha256', $path)),
            409, __('extensions.unavailable'));
        abort_unless($zip->addFile($path, $name), 503);
    }
}
