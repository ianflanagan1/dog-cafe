<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use IanFlanagan\PhpHttpMessages\HttpHeader;
use IanFlanagan\PhpHttpMessages\HttpMethod;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use LogicException;

/**
 * Requests as a browser sends them.
 */
final readonly class Requests
{
    public const string PEER_ADDRESS = '192.0.2.1';

    private function __construct()
    {
    }

    /**
     * @param array<non-empty-string, string> $headers
     */
    public static function get(string $target, array $headers): WebRequest
    {
        return self::of(
            httpMethod: HttpMethod::Get,
            target: $target,
            headers: $headers,
            body: '',
        );
    }

    /**
     * One that sends a form.
     *
     * @param array<non-empty-string, string> $fields
     */
    public static function form(HttpMethod $httpMethod, string $target, array $fields): WebRequest
    {
        return self::of(
            httpMethod: $httpMethod,
            target: $target,
            headers: ['content-type' => 'application/x-www-form-urlencoded;charset=UTF-8'],
            body: http_build_query($fields),
        );
    }

    /**
     * @param array<non-empty-string, string> $headers
     */
    public static function of(HttpMethod $httpMethod, string $target, array $headers, string $body): WebRequest
    {
        $list = [];

        foreach ($headers as $name => $header) {
            $result = HttpHeader::parse($name, $header);
            $list[] = $result instanceof Success ? $result->value : throw new LogicException("Not a header: {$name}");
        }

        return WebRequest::of(
            method: $httpMethod,
            target: $target,
            headers: ImmutableList::fromArray($list),
            body: $body,
            peerAddress: self::PEER_ADDRESS,
        );
    }
}
