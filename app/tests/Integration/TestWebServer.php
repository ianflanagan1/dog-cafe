<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\JsonApi\JsonApi;
use IanFlanagan\PhpHttpClient\HttpClient;
use IanFlanagan\PhpHttpClient\HttpResponseLimit;
use IanFlanagan\PhpHttpClient\HttpTimeout;
use IanFlanagan\PhpHttpMessages\HttpHeader;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use LogicException;

/**
 * The server that tests/with-web-server.sh starts, and what the app asks it with
 */
final readonly class TestWebServer
{
    /** An address that nothing answers at */
    public const string NOBODY = 'http://127.0.0.1:1/';

    private function __construct()
    {
    }

    /**
     * The address that gives an answer with the status and the body. In the body the server replaces {method},
     * {user-agent}, {authorization}, {content-type} and {body} with those of the request, and {rest} with whatever
     * follows this address in the request's.
     *
     * @return non-empty-string
     */
    public static function answering(int $status, string $body): string
    {
        $port = getenv('TEST_WEB_SERVER_PORT');

        return $port === false
            ? throw new LogicException('Run these with task test:integration, which starts a web server for them')
            : "http://127.0.0.1:{$port}/?status={$status}&body=" . rawurlencode($body) . '&rest=';
    }

    /**
     * The server's address, without a path.
     */
    public static function address(): string
    {
        return 'http://127.0.0.1:' . getenv('TEST_WEB_SERVER_PORT');
    }

    /**
     * Each request for the path that the server has received, as "method path authorization".
     *
     * @return ImmutableList<string>
     */
    public static function received(string $path): ImmutableList
    {
        $requests = [];

        foreach (explode(
            separator: "\n",
            string: rtrim((string) file_get_contents((string) getenv('TEST_WEB_SERVER_REQUESTS')), "\n"),
        ) as $line) {
            $request = json_decode(
                json: $line,
                associative: null,
                flags: JSON_OBJECT_AS_ARRAY,
            );

            if (is_array($request) && ($request['target'] ?? null) === $path) {
                $requests[] = ImmutableList::join(
                    list: ImmutableList::fromArray([$request['method'] ?? null, $path, $request['authorization'] ?? null])
                        ->mapNotNull(static fn (mixed $text): ?string => is_string($text) ? $text : null),
                    separator: ' ',
                );
            }
        }

        return ImmutableList::fromArray($requests);
    }

    public static function jsonApi(Log $log): JsonApi
    {
        return new JsonApi(
            httpClient: new HttpClient(),
            httpTimeout: self::httpTimeout(),
            httpResponseLimit: self::httpResponseLimit(),
            userAgent: self::userAgent(),
            log: $log,
        );
    }

    public static function httpTimeout(): HttpTimeout
    {
        $result = HttpTimeout::fromMilliseconds(5_000);

        return $result instanceof Success
            ? $result->value
            : throw new LogicException('The timeout is not valid');
    }

    /**
     * 1,000 bytes
     */
    public static function httpResponseLimit(): HttpResponseLimit
    {
        $result = HttpResponseLimit::fromBytes(1_000);

        return $result instanceof Success
            ? $result->value
            : throw new LogicException('The limit is not valid');
    }

    public static function userAgent(): HttpHeader
    {
        $result = HttpHeader::parse('user-agent', 'DogCafeTests/1');

        return $result instanceof Success
            ? $result->value
            : throw new LogicException('The user agent is not valid');
    }
}
