<?php

namespace App\Modules\Submission;

use App\Modules\Access\SubmissionAccess;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class PrivateFiles
{
    public function __construct(private SubmissionAccess $access) {}

    public function upload(int $actor, int $conference, int $submission, UploadedFile $file): void
    {
        [, $role] = $this->access->forReader($actor, $conference, $submission);
        abort_unless($role === 'author', 404);
        $path = $file->store("submissions/{$conference}", 'private');
        try {
            DB::transaction(function () use ($actor, $conference, $submission, $path): void {
                $query = $this->access->submission($conference, $submission);
                $current = $query->lockForUpdate()->first();
                abort_unless($current !== null && (int) $current->author_id === $actor
                    && $this->access->role($actor, $conference) === 'author', 404);
                abort_if($current->private_path !== null, 409);
                $query->update(['private_path' => $path]);
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($path);
            throw $exception;
        }
    }

    public function download(int $actor, int $conference, int $submission): StreamedResponse
    {
        [$case] = $this->access->forReader($actor, $conference, $submission);
        $disk = Storage::disk('private');
        abort_unless($case->private_path !== null && $disk->exists($case->private_path), 404);

        return $disk->download($case->private_path, 'anonymous-submission.pdf', [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
