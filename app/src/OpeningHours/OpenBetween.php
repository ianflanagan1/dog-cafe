<?php

declare(strict_types=1);

namespace App\OpeningHours;

use IanFlanagan\PhpResultType\Value;

/**
 * The times a venue opens on one day and then closes, such as 09:05 and 17:30. A closing time that is no later than the
 * opening one is on the day after: 12:00 to 00:00 ends at midnight.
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

    /**
     * Whether it opens later in the day than the time, such as 09:05.
     */
    public function opensAfter(string $time): bool
    {
        return strcmp($this->opens, $time) > 0;
    }

    public function closesTheNextDay(): bool
    {
        return strcmp($this->closes, $this->opens) <= 0;
    }
}
