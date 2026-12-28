<?php

declare(strict_types=1);

namespace App\Pictures;

use App\Framework\Support\Log;
use IanFlanagan\PhpHttpClient\HttpClient;
use IanFlanagan\PhpHttpClient\HttpRequest;
use IanFlanagan\PhpHttpClient\HttpResponseLimit;
use IanFlanagan\PhpHttpClient\HttpTimeout;
use IanFlanagan\PhpHttpClient\HttpUrl;
use IanFlanagan\PhpHttpMessages\HttpHeader;
use IanFlanagan\PhpHttpMessages\HttpMethod;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;

/**
 * Downloads pictures over HTTP, following no redirect.
 */
final readonly class HttpPictureDownloads implements PictureDownloads
{
    public function __construct(
        private HttpClient $httpClient,
        private HttpTimeout $httpTimeout,
        private HttpResponseLimit $httpResponseLimit,
        private HttpHeader $userAgent,
    ) {
    }

    #[Override]
    public function download(string $url): Success|Failure
    {
        // Refuses anything else, such as file://, which would let curl read local files
        $httpUrl = HttpUrl::parse($url);

        if ($httpUrl instanceof Failure) {
            Log::error("Invalid URL for a picture: {$url}");
            return Failure::of(PictureError::NoAnswer);
        }

        $response = $this->httpClient->send(HttpRequest::of(
            method: HttpMethod::Get,
            url: $httpUrl->value,
            headers: ImmutableList::fromArray([$this->userAgent]),
            body: '',
            timeout: $this->httpTimeout,
            responseLimit: $this->httpResponseLimit,
        ));

        if ($response instanceof Failure) {
            Log::error("No picture from {$url}: {$response->error->message}");
            return Failure::of(PictureError::NoAnswer);
        }

        if ($response->value->status !== 200) {
            Log::error("No picture from {$url}: HTTP {$response->value->status}");
            return Failure::of(PictureError::NoAnswer);
        }

        $picture = Picture::fromBytes($response->value->body);

        if ($picture instanceof Failure) {
            Log::error("Not a picture the site keeps: {$url}");
        }

        return $picture;
    }
}
