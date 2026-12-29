<?php

declare(strict_types=1);

namespace App\Favourites;

/**
 * Whether a user has saved a venue.
 */
enum FavouriteState
{
    case Saved;
    case NotSaved;
}
