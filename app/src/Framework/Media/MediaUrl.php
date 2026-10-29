<?php

declare(strict_types=1);

namespace App\Framework\Media;

/**
 * Builds the public URL of a file in media storage, which is local disk served by nginx in dev and an S3 bucket in
 * production.
 */
final readonly class MediaUrl
{
    /**
     * @param non-empty-string $baseUrl Where media is served from, without a trailing slash, e.g. `/media` or
     *                                  `https://bucket.example.com`
     */
    public function __construct(private string $baseUrl)
    {
    }

    /**
     * @param non-empty-string $path Path within media storage, e.g. `user/abc.jpg`
     * @return non-empty-string
     */
    public function of(string $path): string
    {
        return $this->baseUrl . '/' . implode('/', array_map(rawurlencode(...), explode('/', $path)));
    }
}
