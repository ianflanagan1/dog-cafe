<?php

declare(strict_types=1);

namespace App\IpLocation;

use App\Framework\Support\Log;
use App\JsonApi\JsonApi;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Override;

/**
 * Asks ip-api.com where an address is.
 */
final readonly class IpApiLocations implements IpLocations
{
    private const string FIELDS = 'countryCode,lat,lon'; // Note: lon, not lng

    public function __construct(private JsonApi $jsonApi)
    {
    }

    #[Override]
    public function locate(string $ip): Success|Failure
    {
        $answer = $this->jsonApi->get('http://ip-api.com/json/' . $ip . '?fields=' . self::FIELDS);

        if ($answer instanceof Failure) {
            return Failure::of(IpLocationError::NoAnswer);
        }

        $location = IpLocation::fromIpApi($answer->value);

        if ($location instanceof Failure && !$this->isDevRequestIp($ip)) {
            Log::warningWithValue('IP location failed', $answer->value);
        }

        return $location;
    }

    /**
     * @param non-empty-string $ip
     */
    private function isDevRequestIp(string $ip): bool
    {
        return in_array(
            needle: $ip,
            haystack: ['127.0.0.1', '::1'],
            strict: true,
        ) ||         // Localhost
            preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $ip) === 1 ||  // Docker bridge
            preg_match('/^192\.168\./', $ip) === 1 ||                     // Home router network
            preg_match('/^10\./', $ip) === 1;                             // Private class A
    }
}
