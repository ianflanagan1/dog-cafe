<?php

declare(strict_types=1);

namespace Tests\Fixtures;

/**
 * Whether a venue is still on the site, or has closed for good
 */
enum Listing
{
    case Current;
    case ClosedForGood;
}
