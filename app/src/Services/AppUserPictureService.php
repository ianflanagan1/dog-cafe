<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Support\File;
use App\Framework\Support\Image;
use App\Framework\Support\Log;
use App\Framework\Support\StandardTypes;
use App\Repositories\AppUserRepository;
use IanFlanagan\PhpResultType\Failure;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;

/**
 * Keeps each user's copy of their login provider's picture in media storage, under `user/`.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class AppUserPictureService
{
    // COUPLED:user-picture-folder: picture-service
    private const string FOLDER = 'user';

    public function __construct(
        private AppUserRepository $appUserRepository,
        private FilesystemOperator $filesystemOperator,
        private Image $image,
        private File $file,
    ) {
    }

    /**
     * Decide what a login does to the user's saved picture.
     *
     * @param ?non-empty-string $existingFilename
     * @param ?non-empty-string $newUrl
     * @param non-empty-string $uniqueSuffix
     */
    public static function change(?string $existingFilename, ?string $newUrl, string $uniqueSuffix): AppUserPictureChange
    {
        if ($newUrl === null) {
            return $existingFilename === null
                ? AppUserPictureChange::Unchanged
                : AppUserPictureChange::Remove;
        }

        return $existingFilename !== null && self::compare($existingFilename, $newUrl, $uniqueSuffix)
            ? AppUserPictureChange::Unchanged
            : AppUserPictureChange::Replace;
    }

    /**
     * Download an image from the given URL and save it to media storage.
     *
     * Returning null indicates failure to download or save, which should be treated the same as if no image URL was given.
     *
     * @param non-empty-string $url
     * @param non-empty-string $uniqueSuffix
     * @return ?non-empty-string The saved filename
     */
    public function save(string $url, string $uniqueSuffix): ?string
    {
        $tempDir = sys_get_temp_dir();
        assert($tempDir !== '', 'The temp directory is always set');

        $download = $this->image->download(
            url: $url,
            path: $tempDir,
            filename: self::createFilename($url, $uniqueSuffix),
            overwrite: true,
            filePermissions: 0600,
            mkdirPermissions: 0700,
        );

        if ($download instanceof Failure) {
            return null;
        }

        $filename = $download->value;

        return $this->store($tempDir . '/' . $filename, $filename)
            ? $filename
            : null;
    }

    /**
     * Move a local file into media storage as the picture `$filename`.
     *
     * @param non-empty-string $file
     * @param non-empty-string $filename
     */
    public function store(string $file, string $filename): bool
    {
        $stream = fopen($file, 'rb');

        if ($stream === false) {
            Log::error("fopen failed: {$file}");
            $this->file->discard($file);
            return false;
        }

        try {
            $this->filesystemOperator->writeStream($this->path($filename), $stream);
        } catch (FilesystemException $filesystemException) {
            Log::error("Failed to store picture {$filename}: {$filesystemException->getMessage()}");
            return false;
        } finally {
            fclose($stream);
            $this->file->discard($file);
        }

        return true;
    }

    /**
     * Deletes a picture from media storage. One that can't be deleted is only logged, as nothing links to it any more.
     *
     * @param non-empty-string $filename
     */
    public function delete(string $filename): void
    {
        try {
            $this->filesystemOperator->delete($this->path($filename));
        } catch (FilesystemException $filesystemException) {
            Log::error("Failed to delete picture {$filename}: {$filesystemException->getMessage()}");
        }
    }

    /**
     * @param PosInt $appUserId
     * @param ?non-empty-string $existingFilename
     * @param ?non-empty-string $newUrl
     * @param non-empty-string $uniqueSuffix
     * @return ?non-empty-string
     */
    public function updateIfChanged(int $appUserId, ?string $existingFilename, ?string $newUrl, string $uniqueSuffix): ?string
    {
        return match (self::change($existingFilename, $newUrl, $uniqueSuffix)) {
            AppUserPictureChange::Unchanged => $existingFilename,
            AppUserPictureChange::Remove    => $this->remove($appUserId, $existingFilename),
            AppUserPictureChange::Replace   => $this->replace($appUserId, $existingFilename, $newUrl, $uniqueSuffix),
        };
    }

    /**
     * Check if the existing picture `$filename` is equal to the picture provided during this OAuth login.
     *
     * `$filename` is appended by the file extension, so use `str_starts_with()` rather than a direct comparison.
     *
     * @param non-empty-string $filename
     * @param non-empty-string $newUrl
     * @param non-empty-string $uniqueSuffix
     */
    private static function compare(string $filename, string $newUrl, string $uniqueSuffix): bool
    {
        return str_starts_with(
            $filename,
            self::createFilename($newUrl, $uniqueSuffix),
        );
    }

    /**
     * @param non-empty-string $url
     * @param non-empty-string $uniqueSuffix
     * @return non-empty-string
     */
    private static function createFilename(string $url, string $uniqueSuffix): string
    {
        return sha1($url . $uniqueSuffix); // @phpstan-ignore disallowed.function (a filename derived from a public URL, not a secret; changing it would re-download every user's picture)
    }

    /**
     * Delete the file (from media) and the reference (from the database).
     *
     * @param PosInt $appUserId
     * @param ?non-empty-string $filename
     */
    private function remove(int $appUserId, ?string $filename): null
    {
        assert($filename !== null, 'Only a saved picture can be removed');

        $this->appUserRepository->updatePicture(id: $appUserId, picture: null);
        $this->delete($filename);

        return null;
    }

    /**
     * Save a new picture to media, update the user's record, and delete the old picture if there is one.
     *
     * @param PosInt $appUserId
     * @param ?non-empty-string $existingFilename
     * @param ?non-empty-string $newUrl
     * @param non-empty-string $uniqueSuffix
     * @return ?non-empty-string
     */
    private function replace(int $appUserId, ?string $existingFilename, ?string $newUrl, string $uniqueSuffix): ?string
    {
        assert($newUrl !== null, 'A picture is only replaced by a new one');

        $filename = $this->save($newUrl, $uniqueSuffix);
        $this->appUserRepository->updatePicture($appUserId, $filename);

        if ($existingFilename !== null) {
            $this->delete($existingFilename);
        }

        return $filename;
    }

    /**
     * @param non-empty-string $filename
     * @return non-empty-string
     */
    private function path(string $filename): string
    {
        return self::FOLDER . '/' . $filename;
    }
}
