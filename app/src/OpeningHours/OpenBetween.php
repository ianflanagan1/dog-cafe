<?php

declare(strict_types=1);

namespace App\OpeningHours;

use IanFlanagan\PhpResultType\Value;

/**
 * The times a venue opens and closes on one day, such as 09:05 and 17:30.
 */
final readonly class OpenBetween implements Value
{
    /**
     * @param non-empty-string $opens
     * @param non-empty-string $closes
     */
    private function __construct(
        public string $opens,
        public string $closes,
    ) {
    }

    /**
     * @param non-empty-string $opens
     * @param non-empty-string $closes
     */
    public static function of(string $opens, string $closes): self
    {
        return new self($opens, $closes);
    }
}
