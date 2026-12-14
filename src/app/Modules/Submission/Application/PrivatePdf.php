<?php

namespace App\Modules\Submission\Application;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PrivatePdf
{
    public const MAX_BYTES = 20_971_520;

    public static function inspect(UploadedFile $file): array
    {
        $bytes = $file->getSize();
        if ($bytes === false || $bytes > self::MAX_BYTES) {
            throw ValidationException::withMessages(['pdf' => __('papers.file_size')]);
        }

        $path = $file->getPathname();
        $head = file_get_contents($path, length: 8);
        $tail = file_get_contents($path, offset: max(0, $bytes - 2048));
        if (strtolower($file->getClientOriginalExtension()) !== 'pdf' || $file->getMimeType() !== 'application/pdf' ||
            ! is_string($head) || preg_match('/^%PDF-[12]\.\d$/D', $head) !== 1 ||
            ! is_string($tail) || preg_match('/%%EOF\s*$/D', $tail) !== 1) {
            throw ValidationException::withMessages(['pdf' => __('papers.pdf_invalid')]);
        }

        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException('The uploaded PDF could not be read.');
        }
        $flags = [];
        $digest = hash_init('sha256');
        $overlap = '';
        try {
            while (! feof($stream)) {
                $chunk = fread($stream, 65_536);
                if ($chunk === false) {
                    throw new RuntimeException('The uploaded PDF could not be read.');
                }
                hash_update($digest, $chunk);
                if ($flags === []) {
                    $prefix = $overlap.$chunk;
                    if (preg_match('~/Author\b\s{0,64}(?:\(\s{0,64}[^)\s]|<[0-9a-f])|<dc:creator\b|/Encrypt\b~i', $prefix) === 1) {
                        $flags[] = 'metadata';
                    }
                    $overlap = substr($prefix, -256);
                }
            }
        } finally {
            fclose($stream);
        }

        return ['bytes' => $bytes, 'file_sha256' => hash_final($digest), 'metadata_flags' => $flags];
    }

    public static function store(UploadedFile $file): string
    {
        $path = Storage::disk('papers')->putFileAs('files', $file, Str::uuid().'.pdf');
        if ($path === false) {
            throw new RuntimeException('The private PDF could not be written.');
        }

        return $path;
    }

    public static function download(string $path, int $version): StreamedResponse
    {
        $disk = Storage::disk('papers');
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, 'manuscript-v'.$version.'.pdf', [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
