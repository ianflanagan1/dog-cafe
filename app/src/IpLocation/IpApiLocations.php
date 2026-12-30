<?php

declare(strict_types=1);

namespace App\IpLocation;

use App\JsonApi\JsonApi;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Override;

/**
 * Asks ip-api.com where an address is.
 */
final readonly class IpApiLocations implements IpLocations
{
    private const string FIELDS = 'countryCode,lat,lon'; // Note: lon, not lng

    /**
     * @param non-empty-string $apiUrl What the address to ask about follows
     */
    public function __construct(
        private JsonApi $jsonApi,
        private string $apiUrl,
        private Log $log,
    ) {
    }

    #[Override]
    public function locate(string $ip): Success|Failure
    {
        $getResult = $this->jsonApi->get($this->apiUrl . $ip . '?fields=' . self::FIELDS);

        if ($getResult instanceof Failure) {
            return Failure::of(IpLocationError::NoAnswer);
        }

        $ipLocationResult = IpLocation::fromIpApi($getResult->value);

        if ($ipLocationResult instanceof Failure && !$this->isDevRequestIp($ip)) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Warning,
                message: 'An IP address has no location',
                fields: ['answer' => (string) json_encode($getResult->value, JSON_PARTIAL_OUTPUT_ON_ERROR)],
            ));
        }

        return $ipLocationResult;
    }

    /**
     * @param non-empty-string $ip
     */
    private function isDevRequestIp(string $ip): bool
    {
        return $ip === '127.0.0.1' || $ip === '::1' ||                    // Localhost
            preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $ip) === 1 ||  // Docker bridge
            preg_match('/^192\.168\./', $ip) === 1 ||                     // Home router network
            preg_match('/^10\./', $ip) === 1;                             // Private class A
    }
}
