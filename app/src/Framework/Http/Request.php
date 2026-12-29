<?php

declare(strict_types=1);

namespace App\Framework\Http;

use App\Framework\Support\StandardTypes;
use App\Framework\Support\Str;
use IanFlanagan\PhpHttpServer\RequestFields;
use RequestParseBodyException;
use UnexpectedValueException;

/**
 * Immutable snapshot of the current HTTP request.
 *
 * Built once per request by fromGlobals(), the only place superglobals are read. Property names follow PSR-7's
 * ServerRequestInterface, so an adapter can be added later if PSR-15 middleware is ever needed.
 *
 * @phpstan-import-type Inputs from StandardTypes
 */
final readonly class Request
{
    /**
     * @param non-empty-string $target Path and query string, e.g. `/list/london?page=2`
     * @param Inputs $query
     * @param Inputs $parsedBody
     * @param array<string, string> $headers Lowercase, hyphenated names, e.g. `x-forwarded-proto`
     * @param array<string, mixed> $serverParams
     */
    public function __construct(
        public HttpMethod $method,
        public string $target,
        public array $query,
        public array $parsedBody,
        public array $headers,
        public array $serverParams,
    ) {
    }

    public static function fromGlobals(): self
    {
        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (is_string($key) && is_string($value) && str_starts_with($key, 'HTTP_')) {
                $headers[strtolower(str_replace(
                    search: '_',
                    replace: '-',
                    subject: substr(string: $key, offset: 5),
                ))] = $value;
            }
        }

        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri = $_SERVER['REQUEST_URI'];

        if (!is_string($requestMethod) || !is_string($requestUri)) {
            throw new UnexpectedValueException('The web server gave no request method or no target');
        }

        $httpMethod = HttpMethod::from(strtolower($requestMethod));

        /** @var Inputs */
        $query = $_GET;

        /** @var array<string, mixed> */
        $serverParams = $_SERVER;

        return new self(
            method: $httpMethod,
            target: $requestUri === ''
                ? '/'
                : $requestUri,
            query: $query,
            parsedBody: self::parseBodyFromGlobals($httpMethod),
            headers: $headers,
            serverParams: $serverParams,
        );
    }

    /**
     * Request target without the query string, e.g. `/list/london`
     */
    public function path(): string
    {
        return explode(
            separator: '?',
            string: $this->target,
            limit: 2,
        )[0];
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /**
     * The client's address, or null when the web server gave none.
     *
     * @return ?non-empty-string
     */
    public function ip(): ?string
    {
        $ip = $this->serverParams['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? Str::nullIfEmpty($ip) : null;
    }

    /**
     * The value of the cookie, as it was sent. Null when the request has none with that name.
     *
     * @param non-empty-string $name
     */
    public function cookie(string $name): ?string
    {
        return RequestFields::fromCookieHeader($this->header('cookie') ?? '')->first($name);
    }

    public function wantsJson(): bool
    {
        return str_contains($this->header('accept') ?? '', 'application/json');
    }

    /**
     * Body inputs for methods that carry a body, otherwise query string inputs.
     *
     * @return Inputs
     */
    public function inputs(): array
    {
        return $this->hasBody() ? $this->parsedBody : $this->query;
    }

    /**
     * @param non-empty-string $key
     * @return ?non-empty-string
     */
    public function formToken(string $key): ?string
    {
        $token = $this->inputs()[$key] ?? null;

        if (!is_string($token) || $token === '') {
            return null;
        }

        return $token;
    }

    /**
     * PHP only populates $_POST for POST, so form bodies of other methods are parsed on demand.
     *
     * @return Inputs
     */
    private static function parseBodyFromGlobals(HttpMethod $httpMethod): array
    {
        if ($httpMethod === HttpMethod::POST) {
            /** @var Inputs */
            return $_POST;
        }

        if (!in_array(
            needle: $httpMethod,
            haystack: [HttpMethod::PUT, HttpMethod::PATCH, HttpMethod::DELETE],
            strict: true,
        )) {
            return [];
        }

        try {
            [$parsedBody] = request_parse_body();
        } catch (RequestParseBodyException) {
            // Body missing, malformed, or not form-encoded
            return [];
        }

        /** @var Inputs */
        return $parsedBody;
    }

    private function hasBody(): bool
    {
        return in_array(
            needle: $this->method,
            haystack: [HttpMethod::POST, HttpMethod::PUT, HttpMethod::PATCH, HttpMethod::DELETE],
            strict: true,
        );
    }
}
