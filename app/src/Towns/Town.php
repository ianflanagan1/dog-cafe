<?php

declare(strict_types=1);

namespace App\Towns;

use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpResultType\Value;

/**
 * A town, with where its centre is and how many venues it has.
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type MapZoom from StandardTypes
 */
final readonly class Town implements Value
{
    /**
     * @param PosInt $id
     * @param non-empty-string $name
     * @param non-empty-string $nameUrl
     * @param non-empty-string $nameUrlLower
     * @param non-empty-string $nameSearch
     * @param non-empty-string $county
     */
    private function __construct(
        public int $id,
        public string $name,
        public string $nameUrl,
        public string $nameUrlLower,
        public string $nameSearch,
        public string $county,
        public int $venueCount,
        public float $lat,
        public float $lng
    ) {
    }

    /**
     * @param PosInt $id
     * @param non-empty-string $name
     * @param non-empty-string $nameUrl
     * @param non-empty-string $nameUrlLower
     * @param non-empty-string $nameSearch
     * @param non-empty-string $county
     */
    public static function of(
        int $id,
        string $name,
        string $nameUrl,
        string $nameUrlLower,
        string $nameSearch,
        string $county,
        int $venueCount,
        float $lat,
        float $lng,
    ): self {
        return new self(
            id: $id,
            name: $name,
            nameUrl: $nameUrl,
            nameUrlLower: $nameUrlLower,
            nameSearch: $nameSearch,
            county: $county,
            venueCount: $venueCount,
            lat: $lat,
            lng: $lng,
        );
    }

    /**
     * @return MapZoom
     */
    public function zoomLevel(): int
    {
        if ($this->venueCount > 100) {
            return 11;
        }

        if ($this->venueCount > 50) {
            return 12;
        }

        return 13;
    }
}
