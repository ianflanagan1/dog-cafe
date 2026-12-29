<?php

declare(strict_types=1);

namespace App\Towns;

/**
 * Every town in the country that is on the site.
 */
interface Towns
{
    /**
     * The towns with a venue, those with the most first.
     *
     * @return list<Town>
     */
    public function withVenues(): array;
}
