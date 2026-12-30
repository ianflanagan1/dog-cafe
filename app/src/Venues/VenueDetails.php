<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\VenueType;
use App\OpeningHours\OpeningHours;
use IanFlanagan\PhpResultType\Value;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * What a venue's own page shows.
 */
final readonly class VenueDetails implements Value
{
    /**
     * @param int<1, max> $id
     * @param non-empty-string $extId
     * @param non-empty-string $name
     * @param non-empty-string $humanUrl
     * @param non-empty-string $town
     * @param ImmutableList<non-empty-string> $images
     * @param ImmutableList<VenueType> $types
     * @param non-empty-string|NotRecorded $street
     * @param non-empty-string|NotRecorded $area
     * @param non-empty-string|NotRecorded $publicPhone
     * @param non-empty-string|NotRecorded $website
     */
    private function __construct(
        public int $id,
        public string $extId,
        public string $name,
        public string $humanUrl,
        public string $town,
        public float $lat,
        public float $lng,
        public ImmutableList $images,
        public ImmutableList $types,
        public OpeningHours $openingHours,
        public string|NotRecorded $street,
        public string|NotRecorded $area,
        public string|NotRecorded $publicPhone,
        public string|NotRecorded $website,
    ) {
    }

    /**
     * @param int<1, max> $id
     * @param non-empty-string $extId
     * @param non-empty-string $name
     * @param non-empty-string $humanUrl
     * @param non-empty-string $town
     * @param ImmutableList<non-empty-string> $images
     * @param ImmutableList<VenueType> $types
     * @param non-empty-string|NotRecorded $street
     * @param non-empty-string|NotRecorded $area
     * @param non-empty-string|NotRecorded $publicPhone
     * @param non-empty-string|NotRecorded $website
     */
    public static function of(
        int $id,
        string $extId,
        string $name,
        string $humanUrl,
        string $town,
        float $lat,
        float $lng,
        ImmutableList $images,
        ImmutableList $types,
        OpeningHours $openingHours,
        string|NotRecorded $street,
        string|NotRecorded $area,
        string|NotRecorded $publicPhone,
        string|NotRecorded $website,
    ): self {
        return new self(
            id: $id,
            extId: $extId,
            name: $name,
            humanUrl: $humanUrl,
            town: $town,
            lat: $lat,
            lng: $lng,
            images: $images,
            types: $types,
            openingHours: $openingHours,
            street: $street,
            area: $area,
            publicPhone: $publicPhone,
            website: $website,
        );
    }
}
