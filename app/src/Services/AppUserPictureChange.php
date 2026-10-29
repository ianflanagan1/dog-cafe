<?php

declare(strict_types=1);

namespace App\Services;

/**
 * What a login does to a user's saved picture, given the picture URL their login provider returned.
 */
enum AppUserPictureChange
{
    case Unchanged;
    case Replace;
    case Remove;
}
