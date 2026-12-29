<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\IpLocation\IpLocation;
use App\IpLocation\IpLocationError;
use App\IpLocation\IpLocations;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Override;

/**
 * Locations held in memory. An address it wasn't given is one that no one can place.
 */
final readonly class FakeIpLocations implements IpLocations
{
    /**
     * @param array<non-empty-string, IpLocation> $locations Each under its address
     */
    public function __construct(private array $locations)
    {
    }

    #[Override]
    public function locate(string $ip): Success|Failure
    {
        $location = $this->locations[$ip] ?? null;

        return $location instanceof IpLocation
            ? Success::of($location)
            : Failure::of(IpLocationError::Unknown);
    }
}
