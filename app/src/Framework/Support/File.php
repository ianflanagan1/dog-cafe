<?php

declare(strict_types=1);

namespace App\Framework\Support;

use App\Framework\HttpClient\HttpClientInterface;
use NoDiscard;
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
     * @param non-empty-string $url
     * @param non-empty-string $file
     * @param bool $overwrite
     * @param Permissions $filePermissions
     * @param Permissions $mkdirPermissions
     * @return bool
     */
    #[NoDiscard]
    public function download(string $url, string $file, bool $overwrite, int $filePermissions, int $mkdirPermissions): bool
    {
        $uri = Uri::parse($url);

        // Anything else (e.g. file://) would let curl read local files or reach non-HTTP services
        if ($uri === null || !in_array($uri->getScheme(), ['http', 'https'], true) || ($uri->getHost() ?? '') === '') {
            Log::error("Invalid URL for download: {$url}");
            return false;
        }

        $tempFile = $file . '.part';

        if (!$this->ensureTargetWritable($file, $overwrite, $mkdirPermissions)) {
            return false;
        }

        if (!$this->ensureTargetWritable($tempFile, $overwrite, $mkdirPermissions)) {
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
            $this->delete($tempFile);
            return false;
        }

        if (filesize($tempFile) === 0) {
            Log::error("Downloaded file was empty at {$tempFile}");
            $this->delete($tempFile);
            return false;
        }

        if (!$this->rename($tempFile, $file, false, $mkdirPermissions)) {
            Log::error("Failed to rename temp file {$tempFile} to {$file}");
            $this->delete($tempFile);
            return false;
        }

        if (!$this->setPermissions($file, $filePermissions)) {
            return false;
        }

        return true;
    }

    /**
     * @param non-empty-string $file
     * @return bool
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
        clearstatcache(true, $file);

        if (file_exists($file)) {
            Log::error("File still exists after deletion: {$file}");
            return false;
        }

        return true;
    }

    /**
     * Atomically renames or moves a file within the same filesystem.
     *
     * @param non-empty-string $source
     * @param non-empty-string $target
     * @param bool $overwrite
     * @param Permissions $mkdirPermissions
     * @return bool
     */
    #[NoDiscard]
    public function rename(string $source, string $target, bool $overwrite, int $mkdirPermissions): bool
    {
        if (!$this->ensureReadable($source)) {
            return false;
        }

        if (!$this->ensureTargetWritable($target, $overwrite, $mkdirPermissions)) {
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
        clearstatcache(true, $source);
        clearstatcache(true, $target);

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
            $this->setPermissions($target, $oldPermissions);
        }

        return true;
    }

    /**
     * @param non-empty-string $location
     * @param NonNegInt $permissions
     * @return bool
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
        clearstatcache(true, $location);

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
     * @return bool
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
     * @return bool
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
     * @param bool $overwrite
     * @param Permissions $mkdirPermissions
     * @return bool
     */
    private function ensureTargetWritable(string $file, bool $overwrite, int $mkdirPermissions): bool
    {
        $path = dirname($file);

        // If directory doesn't exist, create it
        if (!is_dir($path)) {
            if (!mkdir($path, $mkdirPermissions, true) && !is_dir($path)) {
                Log::error("Failed to create directory: {$path}");
                return false;
            }

            return true;
        }

        // Otherwise, check if target file already exist
        if (file_exists($file)) {
            if (!$overwrite) {
                Log::error("Target file already exists: {$file}");
                return false;
            }

            if (!is_writable($file)) {
                Log::error("Target file exists but is not writable: {$file}");
                return false;
            }

            Log::warning("Overwriting file: {$file}");

            if (!$this->delete($file)) {
                return false;
            }
        }

        return true;
    }
}
