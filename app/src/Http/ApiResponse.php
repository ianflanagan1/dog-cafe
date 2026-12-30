<?php

declare(strict_types=1);

namespace App\Http;

use App\Framework\Errors\Error;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use RuntimeException;

/**
 * The API's JSON responses, which hold everything under `data`.
 */
final readonly class ApiResponse
{
    private function __construct()
    {
    }

    /**
     * @param array<string, mixed> $content Of plain values
     */
    public static function of(ResponseStatus $responseStatus, array $content): WebResponse
    {
        $result = WebResponse::json($responseStatus, ['data' => $content]);

        return $result instanceof Success
            ? $result->value
            : throw new RuntimeException("A response can't be made JSON: {$result->error->name}");
    }

    /**
     * @param ImmutableList<Error> $errors
     */
    public static function errors(ResponseStatus $responseStatus, ImmutableList $errors): WebResponse
    {
        return self::of(
            responseStatus: $responseStatus,
            content: ['errors' => $errors->map(static fn (Error $error): array => $error->toArray())->items],
        );
    }
}
