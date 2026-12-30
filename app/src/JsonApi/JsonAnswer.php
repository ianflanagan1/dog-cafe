<?php

declare(strict_types=1);

namespace App\JsonApi;

use IanFlanagan\PhpHttpClient\HttpResponse;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;

/**
 * Reads the JSON that a response holds.
 */
final readonly class JsonAnswer
{
    private function __construct()
    {
    }

    /**
     * The JSON array or object, decoded. Fails when the status isn't one of success, a redirect's among them, or the body
     * is anything else.
     *
     * @return Success<array<mixed>>|Failure<JsonApiError>
     */
    public static function read(HttpResponse $httpResponse): Success|Failure
    {
        if ($httpResponse->status < 200 || $httpResponse->status >= 300) {
            return Failure::of(JsonApiError::Refused);
        }

        $decoded = json_decode(
            json: $httpResponse->body,
            associative: null,
            flags: JSON_OBJECT_AS_ARRAY,
        );

        return is_array($decoded)
            ? Success::of($decoded)
            : Failure::of(JsonApiError::NotJson);
    }
}
