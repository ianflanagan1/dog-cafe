<?php

declare(strict_types=1);

namespace App\Settings;

/**
 * The app's own storage directory, for development.
 */
enum LocalDisk implements MediaStorage
{
    case LocalDisk;
}
