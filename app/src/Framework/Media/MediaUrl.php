<?php

declare(strict_types=1);

namespace App\Framework\Media;

use App\Framework\Support\BuiltUrl;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;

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
     */
    public function of(string $path): SafeUrl
    {
        return BuiltUrl::of($this->baseUrl . '/' . implode(
            separator: '/',
            array: array_map(
                callback: rawurlencode(...),
                array: explode('/', $path),
            ),
        ));
    }
}
