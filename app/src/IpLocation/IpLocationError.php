<?php

declare(strict_types=1);

namespace App\IpLocation;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why an IP address has no location.
 */
enum IpLocationError implements ResultErrorInterface
{
    /** The service that locates addresses gave no usable answer */
    case NoAnswer;

    /** The service doesn't know where the address is */
    case Unknown;
}
