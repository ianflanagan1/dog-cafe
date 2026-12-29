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
        private float $lat,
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
            lat: 51.0,
        );
    }

    public function withVenueCount(int $venueCount): self
    {
        return new self(
            id: $this->id,
            name: $this->name,
            venueCount: $venueCount,
            lat: $this->lat,
        );
    }

    public function withLat(float $lat): self
    {
        return new self(
            id: $this->id,
            name: $this->name,
            venueCount: $this->venueCount,
            lat: $lat,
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
            lat: $this->lat,
            lng: -2.359167,
        );
    }
}
