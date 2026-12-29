<?php

declare(strict_types=1);

namespace App\Enums;

enum VenueOrderBy: int
{
    case Smart  = 1;
    case NearTo = 2;
}
