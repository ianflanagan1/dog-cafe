<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Towns\Town;

/**
 * Towns for tests, which name only what they are about
 */
final readonly class TownBuilder
{
    /**
     * @param int<1, max> $id
     * @param non-empty-string $name
     */
    private function __construct(
        private int $id,
        private string $name,
        private int $venueCount,
    ) {
    }

    /**
     * @param int<1, max> $id
     * @param non-empty-string $name Of letters alone
     */
    public static function named(int $id, string $name): self
    {
        return new self(
            id: $id,
            name: $name,
            venueCount: 1,
        );
    }

    public function withVenueCount(int $venueCount): self
    {
        return new self(
            id: $this->id,
            name: $this->name,
            venueCount: $venueCount,
        );
    }

    public function build(): Town
    {
        return Town::of(
            id: $this->id,
            name: $this->name,
            nameUrl: $this->name,
            nameUrlLower: strtolower($this->name),
            nameSearch: strtolower($this->name),
            county: 'Somerset',
            venueCount: $this->venueCount,
            lat: 51.0,
            lng: -2.359167,
        );
    }
}
