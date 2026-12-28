<?php

declare(strict_types=1);

namespace App\Framework\Support;

/**
 * @phpstan-import-type Permissions from StandardTypes
 */
final readonly class Image
{
    public function __construct(private File $file)
    {
    }

    /**
     * Download an image from a URL to the temp directory to determine it's mime type, then move it to the passed
     * path/filename with the correct extension added.
     *
     * @param non-empty-string $url
     * @param non-empty-string $path
     * @param non-empty-string $filename
     * @param Permissions $filePermissions
     * @param Permissions $mkdirPermissions
     * @return non-empty-string|false The filename with extension, or false on failure
     */
    public function download(string $url, string $path, string $filename, bool $overwrite, int $filePermissions, int $mkdirPermissions): string|false
    {
        $tempFile = sys_get_temp_dir() . '/' . $filename;

        if (!$this->file->download(url: $url, file: $tempFile, overwrite: true, filePermissions: $filePermissions, mkdirPermissions: $mkdirPermissions)) {
            return false;
        }

        $mime = mime_content_type($tempFile);

        if ($mime === false || $mime === '') {
            Log::errorWithValue("`mime_content_type()` failed for: {$url}", $mime);
            $this->file->delete($tempFile);
            return false;
        }

        $ext = $this->extensionFromMime($mime);

        if ($ext === null) {
            Log::error("Unknown MIME type: {$mime} for: {$url}");
            $this->file->delete($tempFile);
            return false;
        }

        $filename .= ".{$ext}";

        if (!$this->file->rename($tempFile, $path . '/' . $filename, $overwrite, $mkdirPermissions)) {
            return false;
        }

        return $filename;
    }

    /**
     * Map known MIME types to extensions.
     *
     * @param non-empty-string $mime
     * @return ?non-empty-string
     */
    private function extensionFromMime(string $mime): ?string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            default      => null,
        };
    }
}
