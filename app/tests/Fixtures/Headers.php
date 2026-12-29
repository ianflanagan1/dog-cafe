<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use IanFlanagan\PhpHttpServer\ResponseHeader;
use IanFlanagan\PhpHttpServer\WebResponse;

/**
 * Reads the headers of a response.
 */
final readonly class Headers
{
    private function __construct()
    {
    }

    /**
     * The value of the first header with that name. Null when the response has none.
     */
    public static function first(WebResponse $webResponse, string $name): ?string
    {
        return $webResponse->headers
            ->find(static fn (ResponseHeader $responseHeader): bool => $responseHeader->name === $name)
            ?->value;
    }
}
