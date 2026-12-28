<?php

declare(strict_types=1);

namespace App\Framework\Support;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;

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
     * path/filename with the correct extension added, replacing any file that is there.
     *
     * @param non-empty-string $url
     * @param non-empty-string $path
     * @param non-empty-string $filename
     * @param Permissions $filePermissions
     * @param Permissions $mkdirPermissions
     * @return Success<non-empty-string>|Failure<ImageError> The filename with extension
     */
    public function download(string $url, string $path, string $filename, int $filePermissions, int $mkdirPermissions): Success|Failure
    {
        $tempFile = sys_get_temp_dir() . '/' . $filename;

        if (!$this->file->download(
            url: $url,
            file: $tempFile,
            filePermissions: $filePermissions,
            mkdirPermissions: $mkdirPermissions,
        )) {
            return Failure::of(ImageError::DownloadFailed);
        }

        $mime = mime_content_type($tempFile);

        if ($mime === false || $mime === '') {
            Log::errorWithValue("`mime_content_type()` failed for: {$url}", $mime);
            $this->file->discard($tempFile);
            return Failure::of(ImageError::TypeUnknown);
        }

        $ext = $this->extensionFromMime($mime);

        if ($ext === null) {
            Log::error("Unknown MIME type: {$mime} for: {$url}");
            $this->file->discard($tempFile);
            return Failure::of(ImageError::TypeUnknown);
        }

        $savedFilename = "{$filename}.{$ext}";

        if (!$this->file->rename(
            $tempFile,
            $path . '/' . $savedFilename,
            ExistingFile::Replace,
            $mkdirPermissions,
        )) {
            return Failure::of(ImageError::MoveFailed);
        }

        return Success::of($savedFilename);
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
