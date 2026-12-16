<?php

namespace App\Services\Storage;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AcademicStorageService
{
    /**
     * Resolve the configured filesystem disk name for private academic files.
     */
    public function diskName(): string
    {
        return (string) config('filesystems.academic_disk', 'local');
    }

    /**
     * Resolve the filesystem disk instance for private academic files.
     */
    public function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    /**
     * Determine whether a stored academic file exists.
     */
    public function exists(?string $path): bool
    {
        if (! $path) {
            return false;
        }

        return $this->disk()->exists($path);
    }

    /**
     * Delete a stored academic file if it exists.
     */
    public function deleteIfExists(?string $path): void
    {
        if ($path && $this->disk()->exists($path)) {
            $this->disk()->delete($path);
        }
    }

    /**
     * Get the byte size of a stored academic file.
     */
    public function size(string $path): int
    {
        return (int) $this->disk()->size($path);
    }

    /**
     * Return a pre-signed temporary redirect when supported (e.g. Cloudflare R2),
     * or stream the file directly from local storage.
     */
    public function downloadResponse(string $path, string $downloadFilename, bool $inline = false): RedirectResponse|StreamedResponse
    {
        $disk = $this->disk();
        $dispositionType = $inline ? 'inline' : 'attachment';
        $safeFilename = str_replace(['"', "\r", "\n"], '', $downloadFilename);

        if ($this->diskName() !== 'local' && $disk->providesTemporaryUrls()) {
            $url = $disk->temporaryUrl(
                $path,
                now()->addMinutes(15),
                [
                    'ResponseContentDisposition' => $dispositionType.'; filename="'.$safeFilename.'"',
                ],
            );

            return redirect()->away($url);
        }

        if ($inline) {
            return $disk->response($path, $downloadFilename, [
                'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
            ]);
        }

        return $disk->download($path, $downloadFilename);
    }
}
