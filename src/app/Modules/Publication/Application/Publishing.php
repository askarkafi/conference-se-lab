<?php

namespace App\Modules\Publication\Application;

use App\Modules\Conference\Contracts\RegistrationConference;
use App\Modules\Decision\Contracts\PublishedPapers;
use App\Modules\Identity\Contracts\ConferencePermissions;
use App\Modules\Submission\Contracts\PublicationFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

final readonly class Publishing
{
    public function __construct(
        private PublishedPapers $decisions,
        private PublicationFiles $files,
        private ConferencePermissions $permissions,
        private RegistrationConference $events,
    ) {}

    public function conferences(int $actor): array
    {
        return $this->events->publishedList($this->decisions->chairsConferences($actor));
    }

    public function currentConsent(int $actor, int $paper): ?object
    {
        return DB::table('publication_consents')->where('author_id', $actor)
            ->whereIn('final_version_id', $this->files->versionIds($actor, $paper))
            ->whereNull('revoked_at')->orderByDesc('final_version_id')->first(['final_version_id', 'include_names']);
    }

    public function consent(int $actor, int $conference, int $paper, int $version, bool $grant, bool $names): void
    {
        DB::transaction(function () use ($actor, $conference, $paper, $version, $grant, $names) {
            $this->events->published($conference, true);
            $file = $this->files->authorVersion($actor, $conference, $paper, $version);
            if ($grant) {
                abort_unless($this->files->available($file), 409, __('extensions.unavailable'));
                DB::table('publication_consents')->updateOrInsert(['final_version_id' => $version], [
                    'author_id' => $actor, 'include_names' => $names, 'granted_at' => now(), 'revoked_at' => null,
                ]);
            } else {
                DB::table('publication_consents')->where('final_version_id', $version)
                    ->where('author_id', $actor)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }
            $this->permissions->audit($actor, $conference, $grant ? 'publication_granted' : 'publication_revoked', 'success');
        }, 3);
    }

    public function preview(int $actor, int $conference): array
    {
        return DB::transaction(function () use ($actor, $conference) {
            $title = $this->events->published($conference, true)['title'];
            $rows = $this->selection($actor, $conference);

            return ['title' => $title, 'rows' => $rows, 'eligible' => count(array_filter($rows, fn ($row) => ! $row['reason']))];
        }, 3);
    }

    private function selection(int $actor, int $conference): array
    {
        $ids = $this->decisions->forChair($actor, $conference);
        $rows = [];
        foreach ($this->files->candidates($conference, $ids, $actor) as $paper) {
            $file = $paper['file'];
            $permission = $file ? DB::table('publication_consents')->where('final_version_id', $file->id)
                ->where('author_id', $paper['owner'])->whereNull('revoked_at')->sharedLock()->first() : null;
            $reason = match (true) {
                ! $file => 'missing_final',
                ! $permission => 'no_consent',
                ! $this->files->available($file) => 'unavailable',
                default => null,
            };
            $rows[] = [
                'id' => $paper['id'], 'title' => $paper['title'], 'reason' => $reason,
                'name' => ! $reason && $permission->include_names ? $this->files->permittedName($paper['id']) : '',
                'file' => $file,
            ];
        }

        return $rows;
    }

    public function export(int $actor, int $conference): BinaryFileResponse
    {
        $directory = storage_path('app/private/publication');
        File::ensureDirectoryExists($directory, 0700);
        $path = tempnam($directory, 'pub-');
        abort_unless($path !== false, 503);
        try {
            abort_unless(realpath(dirname($path)) === realpath($directory), 503);
            DB::transaction(function () use ($actor, $conference, $path) {
                $this->events->published($conference, true);
                $rows = $this->selection($actor, $conference);
                $eligible = array_filter($rows, fn ($row) => $row['reason'] === null);
                abort_unless($eligible, 409, __('extensions.empty'));
                $this->archive($path, $eligible);
                DB::table('publication_exports')->insert([
                    'conference_id' => $conference, 'actor_id' => $actor,
                    'paper_count' => count($eligible), 'created_at' => now(),
                ]);
                $this->permissions->audit($actor, $conference, 'publication_export', 'success');
            });

            return response()->download($path, 'publication-'.$conference.'.zip', [
                'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $error) {
            File::delete($path);
            throw $error;
        }
    }

    private function archive(string $path, array $rows): void
    {
        $zip = new ZipArchive();
        abort_unless($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, 503);
        $csv = fopen('php://temp', 'w+b');
        try {
            fputs($csv, "\xEF\xBB\xBF");
            fputcsv($csv, ['paper_id', 'title', 'permitted_name', 'file'], ',', '"', '', "\r\n");
            foreach ($rows as $row) {
                $name = 'paper-'.$row['id'].'-v'.$row['file']->number.'.pdf';
                $fields = [$row['id'], $this->cell($row['title']), $this->cell($row['name']), $name];
                abort_if(fputcsv($csv, $fields, ',', '"', '', "\r\n") === false, 503);
                $this->files->addVerified($zip, $row['file'], $name);
            }
            rewind($csv);
            abort_unless($zip->addFromString('metadata.csv', stream_get_contents($csv)), 503);
        } finally {
            fclose($csv);
            abort_unless($zip->close(), 503);
        }
    }

    private function cell(string $value): string
    {
        return preg_match('/^[\s\p{C}\p{Z}]*[=+@＝＋＠－-]/u', $value) ? "'".$value : $value;
    }
}
