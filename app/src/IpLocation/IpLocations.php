<?php

declare(strict_types=1);

namespace App\IpLocation;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;

/**
 * Where IP addresses are.
 */
interface IpLocations
{
    /**
     * Roughly where the address is. Fails for one that no one can place, as those of a private network.
     *
     * @param non-empty-string $ip
     * @return Success<IpLocation>|Failure<IpLocationError>
     */
    public function locate(string $ip): Success|Failure;
}
