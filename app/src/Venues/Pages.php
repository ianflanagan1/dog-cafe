<?php

declare(strict_types=1);

namespace App\Venues;

/**
 * Divides a list into pages.
 */
final readonly class Pages
{
    private function __construct()
    {
    }

    /**
     * How many pages hold the items.
     *
     * @param int<0, max> $items
     * @param int<1, max> $pageSize
     * @return int<0, max>
     */
    public static function count(int $items, int $pageSize): int
    {
        return intdiv($items, $pageSize) + ($items % $pageSize > 0 ? 1 : 0);
    }
}
