<?php

declare(strict_types=1);

namespace App\Framework\HttpClient;

use App\Framework\Support\Log;
use CurlSharePersistentHandle;
use Override;

final class CurlHttpClient implements HttpClientInterface
{
    #[Override]
    public function download(string $url, mixed $fileHandle): bool
    {
        return $this->send($url, $fileHandle);
    }

    /**
     * @param non-empty-string $url
     * @param resource $fileHandle
     */
    private function send(string $url, mixed $fileHandle): bool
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
            CURLOPT_FILE            => $fileHandle,
        ];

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

        return true;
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
