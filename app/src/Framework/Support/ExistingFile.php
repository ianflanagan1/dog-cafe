<?php

declare(strict_types=1);

namespace App\Framework\Support;

/**
 * What to do with a file that is where a new one is to go.
 */
enum ExistingFile
{
    case Keep;
    case Replace;
}
