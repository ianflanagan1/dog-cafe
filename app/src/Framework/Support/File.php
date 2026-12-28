<?php

declare(strict_types=1);

namespace App\Framework\Support;

use App\Framework\HttpClient\HttpClientInterface;
use Uri\Rfc3986\Uri;

/**
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type Permissions from StandardTypes
 */
final readonly class File
{
    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    /**
     * Downloads to a file, replacing any that is there.
     *
     * @param non-empty-string $url
     * @param non-empty-string $file
     * @param Permissions $filePermissions
     * @param Permissions $mkdirPermissions
     */
    public function download(string $url, string $file, int $filePermissions, int $mkdirPermissions): bool
    {
        $uri = Uri::parse($url);

        // Anything else (e.g. file://) would let curl read local files or reach non-HTTP services
        if (!$uri instanceof Uri || !in_array(
            needle: $uri->getScheme(),
            haystack: ['http', 'https'],
            strict: true,
        ) || ($uri->getHost() ?? '') === '') {
            Log::error("Invalid URL for download: {$url}");
            return false;
        }

        $tempFile = $file . '.part';

        if (!$this->ensureTargetWritable($file, ExistingFile::Replace, $mkdirPermissions)) {
            return false;
        }

        if (!$this->ensureTargetWritable($tempFile, ExistingFile::Replace, $mkdirPermissions)) {
            return false;
        }

        error_clear_last();

        $fileHandle = fopen($tempFile, 'wb');

        if ($fileHandle === false) {
            $error = error_get_last();
            Log::error("fopen failed: {$tempFile}" . ($error !== null ? ' - ' . $error['message'] : ''));
            return false;
        }

        $res = $this->httpClient->download($url, $fileHandle);
        fclose($fileHandle);

        if ($res === false) {
            $this->discard($tempFile);
            return false;
        }

        if (filesize($tempFile) === 0) {
            Log::error("Downloaded file was empty at {$tempFile}");
            $this->discard($tempFile);
            return false;
        }

        if (!$this->rename(
            source: $tempFile,
            target: $file,
            existingFile: ExistingFile::Keep,
            mkdirPermissions: $mkdirPermissions,
        )) {
            Log::error("Failed to rename temp file {$tempFile} to {$file}");
            $this->discard($tempFile);
            return false;
        }

        return $this->setPermissions($file, $filePermissions);
    }

    /**
     * @param non-empty-string $file
     */
    public function delete(string $file): bool
    {
        if (!$this->ensureWritable($file)) {
            return false;
        }

        error_clear_last();

        if (!unlink($file)) {
            $error = error_get_last();
            Log::error("fopen failed: {$file}" . ($error !== null ? ' - ' . $error['message'] : ''));
            return false;

        }

        // Verify post-conditions
        clearstatcache(clear_realpath_cache: true, filename: $file);

        if (file_exists($file)) {
            Log::error("File still exists after deletion: {$file}");
            return false;
        }

        return true;
    }

    /**
     * Deletes a file nothing needs any more, so one that can't be deleted is only logged.
     *
     * @param non-empty-string $file
     */
    public function discard(string $file): void
    {
        if (!$this->delete($file)) {
            Log::warning("Left behind: {$file}");
        }
    }

    /**
     * Atomically renames or moves a file within the same filesystem.
     *
     * @param non-empty-string $source
     * @param non-empty-string $target
     * @param Permissions $mkdirPermissions
     */
    public function rename(string $source, string $target, ExistingFile $existingFile, int $mkdirPermissions): bool
    {
        if (!$this->ensureReadable($source)) {
            return false;
        }

        if (!$this->ensureTargetWritable($target, $existingFile, $mkdirPermissions)) {
            return false;
        }

        $oldPermissions = fileperms($source) & 0777;

        error_clear_last();

        if (!rename($source, $target)) {
            $error = error_get_last();
            Log::error("rename failed: {$source} → {$target}" . ($error !== null ? ' - ' . $error['message'] : ''));
            return false;
        }

        // Verify post-conditions
        clearstatcache(clear_realpath_cache: true, filename: $source);
        clearstatcache(clear_realpath_cache: true, filename: $target);

        if (file_exists($source)) {
            Log::error("Source file still exists after rename: {$source}");
            return false;
        }

        if (!file_exists($target)) {
            Log::error("Target file missing after rename: {$target}");
            return false;
        }

        $newPermissions = fileperms($target) & 0777;

        if ($oldPermissions !== $newPermissions) {
            $oldOctal = FilePermissions::toOctal($oldPermissions);
            $newOctal = FilePermissions::toOctal($newPermissions);

            Log::warning("Permissions were not preserved. From {$oldOctal} to {$newOctal}");

            if (!$this->setPermissions($target, $oldPermissions)) {
                Log::warning("Permissions stay at {$newOctal}: {$target}");
            }
        }

        return true;
    }

    /**
     * @param non-empty-string $location
     * @param NonNegInt $permissions
     */
    public function setPermissions(string $location, int $permissions): bool
    {
        error_clear_last();

        if (!chmod($location, $permissions)) {
            $error = error_get_last();
            Log::error("chmod failed: {$location}" . ($error !== null ? ' - ' . $error['message'] : ''));
            return false;
        }

        // Verify post-conditions
        clearstatcache(clear_realpath_cache: true, filename: $location);

        $newPermissions = fileperms($location) & 0777;

        if ($newPermissions !== $permissions) {
            $octal = FilePermissions::toOctal($permissions);
            $newOctal = FilePermissions::toOctal($newPermissions);

            Log::error("chmod succeeded but permissions mismatch on {$location}: expected {$octal}, got {$newOctal}");
            return false;
        }

        return true;
    }

    /**
     * @param non-empty-string $file
     */
    private function ensureReadable(string $file): bool
    {
        if (!file_exists($file)) {
            Log::error("File doesn't exist: {$file}");
            return false;
        }

        if (!is_readable($file)) {
            Log::error("File isn't readable: {$file}");
            return false;
        }

        return true;
    }

    /**
     * @param non-empty-string $file
     */
    private function ensureWritable(string $file): bool
    {
        if (!file_exists($file)) {
            Log::error("File doesn't exist: {$file}");
            return false;
        }

        if (!is_writable($file)) {
            Log::error("File isn't readable: {$file}");
            return false;
        }

        return true;
    }

    /**
     * @param non-empty-string $file
     * @param Permissions $mkdirPermissions
     */
    private function ensureTargetWritable(string $file, ExistingFile $existingFile, int $mkdirPermissions): bool
    {
        $path = dirname($file);

        // If directory doesn't exist, create it
        if (!is_dir($path)) {
            if (!mkdir(directory: $path, permissions: $mkdirPermissions, recursive: true) && !is_dir($path)) {
                Log::error("Failed to create directory: {$path}");
                return false;
            }

            return true;
        }

        // Otherwise, check if target file already exist
        return !file_exists($file) || $this->makeWay($file, $existingFile);
    }

    /**
     * Whether a file that was at the target is gone.
     *
     * @param non-empty-string $file
     */
    private function makeWay(string $file, ExistingFile $existingFile): bool
    {
        if ($existingFile === ExistingFile::Keep) {
            Log::error("Target file already exists: {$file}");
            return false;
        }

        if (!is_writable($file)) {
            Log::error("Target file exists but is not writable: {$file}");
            return false;
        }

        Log::warning("Overwriting file: {$file}");

        return $this->delete($file);
    }
}
