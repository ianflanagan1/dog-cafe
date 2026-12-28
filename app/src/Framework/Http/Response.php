<?php

declare(strict_types=1);

namespace App\Framework\Http;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use JsonException;
use NoDiscard;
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
     */
    private function __construct(
        public int $status,
        public array $headers,
        public string $body,
    ) {
    }

    #[NoDiscard]
    public function withHeader(string $name, string $value): self
    {
        return clone($this, [
            'headers' => [...$this->headers, strtolower($name) => $value],
        ]);
    }

    /**
     * @param PosInt $status
     */
    public static function html(int $status, SafeHtml $html): self
    {
        return new self($status, ['content-type' => 'text/html; charset=utf-8'], $html->markup);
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
        return self::jsonBody($status, ['data' => ['errors' => $errors]]);
    }

    /**
     * @param PosInt $status
     */
    public static function jsonError(int $status, ErrorCode $errorCode): self
    {
        return self::jsonErrors($status, [new Error($errorCode, [])]);
    }

    /**
     * @param PosInt $status
     */
    public static function redirect(int $status, SafeUrl $url): self
    {
        return new self($status, ['location' => $url->address], '');
    }

    public static function noContent(): self
    {
        return new self(204, [], '');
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
            throw new RuntimeException('Failed to encode JSON: ' . $jsonException->getMessage(), 0, $jsonException);
        }

        return new self($status, ['content-type' => 'application/json; charset=utf-8'], $body);
    }
}
