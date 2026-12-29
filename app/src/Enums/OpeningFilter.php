<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Which venues a search gives by their opening times.
 */
enum OpeningFilter
{
    case AnyTime;
    case OpenNow;
}
