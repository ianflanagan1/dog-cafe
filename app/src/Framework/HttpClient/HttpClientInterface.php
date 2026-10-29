<?php

declare(strict_types=1);

namespace App\Framework\HttpClient;

use NoDiscard;
use SensitiveParameter;

/**
 * Outgoing HTTP requests. Each method logs its own failure and returns false.
 *
 * @phpstan-type Headers list<non-empty-string>
 * @phpstan-type Form array<string, ?scalar>
 */
interface HttpClientInterface
{
    /**
     * GET a URL whose response body is a JSON array or object.
     *
     * @param non-empty-string $url
     * @param Headers $headers
     * @return array<mixed>|false
     */
    #[NoDiscard]
    public function getJson(string $url, #[SensitiveParameter] array $headers): array|false;

    /**
     * POST a URL-encoded form to a URL whose response body is a JSON array or object.
     *
     * @param non-empty-string $url
     * @param Headers $headers
     * @param Form $form
     * @return array<mixed>|false
     */
    #[NoDiscard]
    public function postFormForJson(string $url, #[SensitiveParameter] array $headers, #[SensitiveParameter] array $form): array|false;

    /**
     * GET a URL, writing its response body to an open file handle.
     *
     * @param non-empty-string $url
     * @param resource $fileHandle
     */
    #[NoDiscard]
    public function download(string $url, mixed $fileHandle): bool;
}
