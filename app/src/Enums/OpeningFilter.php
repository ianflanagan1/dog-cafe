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

    /**
     * What an `open_now` parameter asks for: being in the request is enough, whatever its value.
     */
    public static function whenPresent(): self
    {
        return self::OpenNow;
    }
}
