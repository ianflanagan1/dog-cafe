<?php

declare(strict_types=1);

namespace App\Framework\HttpClient;

use App\Framework\Support\Log;
use CurlSharePersistentHandle;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Override;
use SensitiveParameter;

/**
 * @phpstan-import-type Headers from HttpClientInterface
 * @phpstan-import-type Form from HttpClientInterface
 */
final class CurlHttpClient implements HttpClientInterface
{
    #[Override]
    public function getJson(string $url, #[SensitiveParameter] array $headers): Success|Failure
    {
        return $this->decodeJson($this->send(
            url: $url,
            headers: $headers,
            form: [],
            fileHandle: null,
        ));
    }

    #[Override]
    public function postFormForJson(string $url, #[SensitiveParameter] array $headers, #[SensitiveParameter] array $form): Success|Failure
    {
        return $this->decodeJson($this->send(
            url: $url,
            headers: $headers,
            form: $form,
            fileHandle: null,
        ));
    }

    #[Override]
    public function download(string $url, mixed $fileHandle): bool
    {
        return $this->send(
            url: $url,
            headers: [],
            form: [],
            fileHandle: $fileHandle,
        ) !== false;
    }

    /**
     * @return Success<array<mixed>>|Failure<HttpClientError>
     */
    private function decodeJson(string|bool $body): Success|Failure
    {
        if ($body === false) {
            return Failure::of(HttpClientError::RequestFailed);
        }

        if (!is_string($body) || $body === '') {
            Log::errorWithValue('Response invalid', $body);
            return Failure::of(HttpClientError::ResponseInvalid);
        }

        $decoded = json_decode(json: $body, associative: true);

        if (!is_array($decoded)) {
            Log::errorWithValue('Response is not array', $decoded);
            return Failure::of(HttpClientError::ResponseInvalid);
        }

        return Success::of($decoded);
    }

    /**
     * @param non-empty-string $url
     * @param Headers $headers
     * @param Form $form POSTed when not empty, otherwise the request is a GET
     * @param ?resource $fileHandle
     * @return string|bool The response body, true if it was written to `$fileHandle`, or false on error
     */
    private function send(string $url, #[SensitiveParameter] array $headers, #[SensitiveParameter] array $form, mixed $fileHandle): string|bool
    {
        $handle = curl_init();

        if ($handle === false) {
            Log::error("curl_init failed for URL: {$url}");
            return false;
        }

        $options = [
            CURLOPT_URL             => $url,
            CURLOPT_USERAGENT       => 'DogCafe/1.0',
            CURLOPT_SSL_VERIFYPEER  => true,    // Validate SSL certificate authenticity
            CURLOPT_SSL_VERIFYHOST  => 2,       // Confirm URL's hostname matches SSL certificate
            CURLOPT_FAILONERROR     => false,   // Don't HTTP status >= 400 as failure
            CURLOPT_FOLLOWLOCATION  => true,    // Follow redirects
            CURLOPT_MAXREDIRS       => 10,
            CURLOPT_PROTOCOLS_STR       => 'http,https',    // Never file://, gopher:// etc., even via redirect
            CURLOPT_REDIR_PROTOCOLS_STR => 'http,https',
            CURLOPT_CONNECTTIMEOUT  => 5,
            CURLOPT_TIMEOUT         => 30,
            CURLOPT_HEADER          => false,   // Output only contains body
            CURLOPT_SHARE           => $this->persistentShare(),
        ];

        if ($headers !== []) {
            $options[CURLOPT_HTTPHEADER] = $headers;
        }

        if ($form !== []) {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($form);
        }

        // Response is written to disk (return value is true (success) or false (failure))
        if ($fileHandle !== null) {
            $options[CURLOPT_FILE] = $fileHandle;

            // Response is returned by this method as string, or false (failure)
        } else {
            $options[CURLOPT_RETURNTRANSFER] = true;
        }

        curl_setopt_array($handle, $options);

        $res = curl_exec($handle);

        if ($res === false) {
            Log::error("curl_exec failed for {$url}: " . curl_error($handle));
            return false;
        }

        $httpCode = curl_getinfo($handle, CURLINFO_HTTP_CODE);

        if ($httpCode >= 400) {
            Log::errorWithValue("Download returned HTTP {$httpCode} for {$url}", $res);
            return false;
        }

        return $res;
    }

    /**
     * DNS cache, connections and TLS sessions shared by every request this worker makes, so repeat calls to the same
     * host skip the lookup and handshake. Cookies are deliberately not shared between users' requests.
     */
    private function persistentShare(): CurlSharePersistentHandle
    {
        return curl_share_init_persistent([
            CURL_LOCK_DATA_DNS,
            CURL_LOCK_DATA_CONNECT,
            CURL_LOCK_DATA_SSL_SESSION,
        ]);
    }
}
