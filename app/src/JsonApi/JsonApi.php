<?php

declare(strict_types=1);

namespace App\JsonApi;

use App\Framework\Support\Log;
use IanFlanagan\PhpHttpClient\HttpClient;
use IanFlanagan\PhpHttpClient\HttpRequest;
use IanFlanagan\PhpHttpClient\HttpResponseLimit;
use IanFlanagan\PhpHttpClient\HttpTimeout;
use IanFlanagan\PhpHttpClient\HttpUrl;
use IanFlanagan\PhpHttpMessages\HttpHeader;
use IanFlanagan\PhpHttpMessages\HttpHeaderError;
use IanFlanagan\PhpHttpMessages\HttpMethod;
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
            header: null,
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
            header: HttpHeader::parse('authorization', 'Bearer ' . $accessToken),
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
            header: HttpHeader::parse('content-type', 'application/x-www-form-urlencoded'),
            body: http_build_query($form),
        );
    }

    /**
     * @param Success<HttpHeader>|Failure<HttpHeaderError>|null $header What the request has besides its user agent, if anything
     * @return Success<array<mixed>>|Failure<JsonApiError>
     */
    private function send(HttpMethod $method, string $url, #[SensitiveParameter] Success|Failure|null $header, #[SensitiveParameter] string $body): Success|Failure
    {
        $httpUrl = HttpUrl::parse($url);

        if ($httpUrl instanceof Failure || $header instanceof Failure) {
            Log::error("Invalid URL or header for: {$url}");
            return Failure::of(JsonApiError::RequestInvalid);
        }

        $response = $this->httpClient->send(HttpRequest::of(
            method: $method,
            url: $httpUrl->value,
            headers: ImmutableList::fromArray(
                $header === null
                    ? [$this->userAgent]
                    : [$this->userAgent, $header->value],
            ),
            body: $body,
            timeout: $this->httpTimeout,
            responseLimit: $this->httpResponseLimit,
        ));

        if ($response instanceof Failure) {
            Log::error("No response from {$url}: {$response->error->message}");
            return Failure::of(JsonApiError::NoResponse);
        }

        $answer = JsonAnswer::read($response->value);

        if ($answer instanceof Failure) {
            Log::errorWithValue(
                message: "{$answer->error->name}: HTTP {$response->value->status} from {$url}",
                value: $response->value->body,
            );
        }

        return $answer;
    }
}
