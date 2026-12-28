<?php

declare(strict_types=1);

namespace App\Framework\HttpClient;

/**
 * Outgoing HTTP requests. Each method logs its own failure.
 */
interface HttpClientInterface
{
    /**
     * GET a URL, writing its response body to an open file handle.
     *
     * @param non-empty-string $url
     * @param resource $fileHandle
     */
    public function download(string $url, mixed $fileHandle): bool;
}
