<?php

declare(strict_types=1);

namespace App\MapPoints;

/**
 * Where the points of a zoomed-out map come from. The cache files are made only for production, so development, which
 * has few venues, does without them.
 */
enum ZoomedOutPoints
{
    case FromCacheFiles;
    case FromDatabase;
}
