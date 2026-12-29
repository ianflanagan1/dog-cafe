<?php

declare(strict_types=1);

namespace App\JsonApi;

use IanFlanagan\PhpHttpClient\HttpClient;
use IanFlanagan\PhpHttpClient\HttpRequest;
use IanFlanagan\PhpHttpClient\HttpResponseLimit;
use IanFlanagan\PhpHttpClient\HttpTimeout;
use IanFlanagan\PhpHttpClient\HttpUrl;
use IanFlanagan\PhpHttpMessages\HttpHeader;
use IanFlanagan\PhpHttpMessages\HttpHeaderError;
use IanFlanagan\PhpHttpMessages\HttpMethod;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use SensitiveParameter;

/**
 * Asks other sites' APIs for JSON, for the adapters that know each API. Each method logs its own failure.
 */
final readonly class JsonApi
{
    public function __construct(
        private HttpClient $httpClient,
        private HttpTimeout $httpTimeout,
        private HttpResponseLimit $httpResponseLimit,
        private HttpHeader $userAgent,
        private Log $log,
    ) {
    }

    /**
     * The JSON at the URL.
     *
     * @return Success<array<mixed>>|Failure<JsonApiError>
     */
    public function get(string $url): Success|Failure
    {
        return $this->send(
            method: HttpMethod::Get,
            url: $url,
            headerResult: null,
            body: '',
        );
    }

    /**
     * The JSON that the URL gives to whoever holds the access token.
     *
     * @return Success<array<mixed>>|Failure<JsonApiError>
     */
    public function getAuthorized(string $url, #[SensitiveParameter] string $accessToken): Success|Failure
    {
        return $this->send(
            method: HttpMethod::Get,
            url: $url,
            headerResult: HttpHeader::parse('authorization', 'Bearer ' . $accessToken),
            body: '',
        );
    }

    /**
     * The JSON that answers the form.
     *
     * @param array<string, string> $form
     * @return Success<array<mixed>>|Failure<JsonApiError>
     */
    public function postForm(string $url, #[SensitiveParameter] array $form): Success|Failure
    {
        return $this->send(
            method: HttpMethod::Post,
            url: $url,
            headerResult: HttpHeader::parse('content-type', 'application/x-www-form-urlencoded'),
            body: http_build_query($form),
        );
    }

    /**
     * @param Success<HttpHeader>|Failure<HttpHeaderError>|null $headerResult What the request has besides its user agent, if anything
     * @return Success<array<mixed>>|Failure<JsonApiError>
     */
    private function send(HttpMethod $method, string $url, #[SensitiveParameter] Success|Failure|null $headerResult, #[SensitiveParameter] string $body): Success|Failure
    {
        $httpUrlResult = HttpUrl::parse($url);

        if ($httpUrlResult instanceof Failure || $headerResult instanceof Failure) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Error,
                message: 'An API request has an invalid URL or header',
                fields: ['url' => $url],
            ));
            return Failure::of(JsonApiError::RequestInvalid);
        }

        $sendResult = $this->httpClient->send(HttpRequest::of(
            method: $method,
            url: $httpUrlResult->value,
            headers: ImmutableList::fromArray(
                $headerResult === null
                    ? [$this->userAgent]
                    : [$this->userAgent, $headerResult->value],
            ),
            body: $body,
            timeout: $this->httpTimeout,
            responseLimit: $this->httpResponseLimit,
        ));

        if ($sendResult instanceof Failure) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Error,
                message: 'An API gave no response',
                fields: ['url' => $url, 'reason' => $sendResult->error->message],
            ));
            return Failure::of(JsonApiError::NoResponse);
        }

        $readResult = JsonAnswer::read($sendResult->value);

        if ($readResult instanceof Failure) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Error,
                message: 'An API gave no usable answer',
                fields: [
                    'url'    => $url,
                    'error'  => $readResult->error->name,
                    'status' => $sendResult->value->status,
                    'body'   => $sendResult->value->body,
                ],
            ));
        }

        return $readResult;
    }
}
