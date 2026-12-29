<?php

declare(strict_types=1);

namespace App\Enums;

use DateTimeZone;

enum Locality
{
    case UnitedKingdom;

    public function timezone(): DateTimeZone
    {
        return match ($this) {
            self::UnitedKingdom => new DateTimeZone('Europe/London'),
        };
    }
}
