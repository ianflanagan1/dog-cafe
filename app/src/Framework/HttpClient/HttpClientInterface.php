<?php

declare(strict_types=1);

namespace App\Framework\HttpClient;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use SensitiveParameter;

/**
 * Outgoing HTTP requests. Each method logs its own failure.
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
     * @return Success<array<mixed>>|Failure<HttpClientError>
     */
    public function getJson(string $url, #[SensitiveParameter] array $headers): Success|Failure;

    /**
     * POST a URL-encoded form to a URL whose response body is a JSON array or object.
     *
     * @param non-empty-string $url
     * @param Headers $headers
     * @param Form $form
     * @return Success<array<mixed>>|Failure<HttpClientError>
     */
    public function postFormForJson(string $url, #[SensitiveParameter] array $headers, #[SensitiveParameter] array $form): Success|Failure;

    /**
     * GET a URL, writing its response body to an open file handle.
     *
     * @param non-empty-string $url
     * @param resource $fileHandle
     */
    public function download(string $url, mixed $fileHandle): bool;
}
