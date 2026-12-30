<?php

declare(strict_types=1);

namespace App\Towns;

use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Every town in the country that is on the site.
 */
interface Towns
{
    /**
     * The towns with a venue, those with the most first.
     *
     * @return ImmutableList<Town>
     */
    public function withVenues(): ImmutableList;
}
