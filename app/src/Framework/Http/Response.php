<?php

declare(strict_types=1);

namespace App\Framework\Http;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpServer\Cookie;
use JsonException;
use RuntimeException;

/**
 * Immutable HTTP response returned by every controller action.
 *
 * Building one has no side effects; App::run() is the only place that sends status, headers and body. Property names
 * follow PSR-7's ResponseInterface, so an adapter can be added later if PSR-15 middleware is ever needed.
 * The constructor is private so that HTML is only ever sent from a SafeHtml, whose values are escaped. ViewRenderer builds the
 * pages, as it knows the request's auth state.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class Response
{
    /**
     * @param PosInt $status
     * @param array<string, string> $headers Lowercase, hyphenated names, e.g. `content-type`
     * @param list<Cookie> $cookies Those to set
     */
    private function __construct(
        public int $status,
        public array $headers,
        public array $cookies,
        public string $body,
    ) {
    }

    /**
     * @param PosInt $status
     */
    public static function html(int $status, SafeHtml $html): self
    {
        return new self(
            status: $status,
            headers: ['content-type' => 'text/html; charset=utf-8'],
            cookies: [],
            body: $html->markup,
        );
    }

    /**
     * @param PosInt $status
     * @param array<string, mixed> $content
     */
    public static function json(int $status, array $content): self
    {
        return self::jsonBody($status, ['data' => $content]);
    }

    /**
     * @param PosInt $status
     * @param non-empty-list<Error> $errors
     */
    public static function jsonErrors(int $status, array $errors): self
    {
        return self::jsonBody(
            status: $status,
            content: ['data' => ['errors' => array_map(static fn (Error $error): array => $error->toArray(), $errors)]],
        );
    }

    /**
     * @param PosInt $status
     */
    public static function jsonError(int $status, ErrorCode $errorCode): self
    {
        return self::jsonErrors(
            status: $status,
            errors: [Error::of(code: $errorCode, placeholders: [])],
        );
    }

    /**
     * @param PosInt $status
     */
    public static function redirect(int $status, SafeUrl $url): self
    {
        return new self(
            status: $status,
            headers: ['location' => $url->address],
            cookies: [],
            body: '',
        );
    }

    public static function noContent(): self
    {
        return new self(
            status: 204,
            headers: [],
            cookies: [],
            body: '',
        );
    }

    public function withHeader(string $name, string $value): self
    {
        return clone($this, [
            'headers' => [...$this->headers, strtolower($name) => $value],
        ]);
    }

    public function withCookie(Cookie $cookie): self
    {
        return clone($this, [
            'cookies' => [...$this->cookies, $cookie],
        ]);
    }

    /**
     * @param PosInt $status
     * @param array<string, mixed> $content
     */
    private static function jsonBody(int $status, array $content): self
    {
        try {
            $body = json_encode($content, JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new RuntimeException(
                message: 'Failed to encode JSON: ' . $jsonException->getMessage(),
                code: 0,
                previous: $jsonException,
            );
        }

        return new self(
            status: $status,
            headers: ['content-type' => 'application/json; charset=utf-8'],
            cookies: [],
            body: $body,
        );
    }
}
