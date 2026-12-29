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
        $httpUrlResult = HttpUrl::parse($url);

        if ($httpUrlResult instanceof Failure) {
            Log::error("Invalid URL for a picture: {$url}");
            return Failure::of(PictureError::NoAnswer);
        }

        $sendResult = $this->httpClient->send(HttpRequest::of(
            method: HttpMethod::Get,
            url: $httpUrlResult->value,
            headers: ImmutableList::fromArray([$this->userAgent]),
            body: '',
            timeout: $this->httpTimeout,
            responseLimit: $this->httpResponseLimit,
        ));

        if ($sendResult instanceof Failure) {
            Log::error("No picture from {$url}: {$sendResult->error->message}");
            return Failure::of(PictureError::NoAnswer);
        }

        if ($sendResult->value->status !== 200) {
            Log::error("No picture from {$url}: HTTP {$sendResult->value->status}");
            return Failure::of(PictureError::NoAnswer);
        }

        $pictureResult = Picture::fromBytes($sendResult->value->body);

        if ($pictureResult instanceof Failure) {
            Log::error("Not a picture the site keeps: {$url}");
        }

        return $pictureResult;
    }
}
