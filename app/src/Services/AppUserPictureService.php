<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Support\StandardTypes;
use App\Pictures\PictureDownloads;
use App\Users\AppUsers;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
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
        private AppUsers $appUsers,
        private FilesystemOperator $filesystemOperator,
        private PictureDownloads $pictureDownloads,
        private Log $log,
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

        return $existingFilename !== null && self::compare(
            filename: $existingFilename,
            newUrl: $newUrl,
            uniqueSuffix: $uniqueSuffix,
        )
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
        $result = $this->pictureDownloads->download($url);

        if ($result instanceof Failure) {
            return null;
        }

        $filename = self::createFilename($url, $uniqueSuffix) . '.' . $result->value->pictureType->value;

        try {
            $this->filesystemOperator->write($this->path($filename), $result->value->bytes);
        } catch (FilesystemException $filesystemException) {
            $this->log->record(LogEvent::fromThrowable("Can't store a picture", $filesystemException));
            return null;
        }

        return $filename;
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
            $this->log->record(LogEvent::fromThrowable("Can't delete a picture", $filesystemException));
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
        return match (self::change(
            existingFilename: $existingFilename,
            newUrl: $newUrl,
            uniqueSuffix: $uniqueSuffix,
        )) {
            AppUserPictureChange::Unchanged => $existingFilename,
            AppUserPictureChange::Remove,
            AppUserPictureChange::Replace   => $this->replace(
                appUserId: $appUserId,
                existingFilename: $existingFilename,
                newUrl: $newUrl,
                uniqueSuffix: $uniqueSuffix,
            ),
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
            haystack: $filename,
            needle: self::createFilename($newUrl, $uniqueSuffix),
        );
    }

    /**
     * @param non-empty-string $url
     * @param non-empty-string $uniqueSuffix
     * @return non-empty-string
     */
    private static function createFilename(string $url, string $uniqueSuffix): string
    {
        // The picture column holds 45 characters: these 40, a dot and the longest extension
        return substr(
            string: hash(
                algo: 'sha256',
                data: $url . $uniqueSuffix,
                binary: false,
            ),
            offset: 0,
            length: 40,
        );
    }

    /**
     * Save the new picture, if there is one, to media, update the user's record, and delete the old picture if there is one.
     *
     * @param PosInt $appUserId
     * @param ?non-empty-string $existingFilename
     * @param ?non-empty-string $newUrl
     * @param non-empty-string $uniqueSuffix
     * @return ?non-empty-string
     */
    private function replace(int $appUserId, ?string $existingFilename, ?string $newUrl, string $uniqueSuffix): ?string
    {
        $filename = $newUrl === null
            ? null
            : $this->save($newUrl, $uniqueSuffix);

        $this->appUsers->updatePicture($appUserId, $filename);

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
