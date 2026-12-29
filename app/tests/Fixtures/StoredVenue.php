<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Enums\VenueType;
use App\OpeningHours\OpenBetween;
use App\OpeningHours\OpeningHours;
use App\Venues\NotRecorded;
use App\Venues\VenueDetails;
use App\Venues\VenueSummary;

/**
 * A venue as the site has it, for tests, which name only what they are about: a cafe in town 1 that never opens
 */
final readonly class StoredVenue
{
    /**
     * @param int<1, max> $id
     * @param list<VenueType> $types
     * @param int<1, max> $townId
     * @param list<non-empty-string> $images
     * @param non-empty-string|NotRecorded $street
     */
    private function __construct(
        public int $id,
        public array $types,
        public int $townId,
        public float $lat,
        public float $lng,
        public OpeningHours $openingHours,
        public Listing $listing,
        public array $images,
        public string|NotRecorded $street,
    ) {
    }

    /**
     * @param int<1, max> $id
     */
    public static function numbered(int $id): self
    {
        return new self(
            id: $id,
            types: [VenueType::Cafe],
            townId: 1,
            lat: 51.5,
            lng: -0.1391598,
            openingHours: OpeningHours::of([]),
            listing: Listing::Current,
            images: [],
            street: NotRecorded::ForVenue,
        );
    }

    /**
     * @param list<VenueType> $types
     */
    public function withTypes(array $types): self
    {
        return $this->with(['types' => $types]);
    }

    /**
     * @param int<1, max> $townId
     */
    public function withTown(int $townId): self
    {
        return $this->with(['townId' => $townId]);
    }

    public function at(float $lat, float $lng): self
    {
        return $this->with(['lat' => $lat, 'lng' => $lng]);
    }

    /**
     * @param int<0, 6> $day
     * @param non-empty-string $opens
     * @param non-empty-string $closes
     */
    public function openOn(int $day, string $opens, string $closes): self
    {
        return $this->with(
            ['openingHours' => OpeningHours::of([$day => OpenBetween::of($opens, $closes)] + $this->openingHours->byDay)],
        );
    }

    public function closedForGood(): self
    {
        return $this->with(['listing' => Listing::ClosedForGood]);
    }

    /**
     * @param list<non-empty-string> $images
     */
    public function withImages(array $images): self
    {
        return $this->with(['images' => $images]);
    }

    /**
     * @param non-empty-string $street
     */
    public function withStreet(string $street): self
    {
        return $this->with(['street' => $street]);
    }

    /**
     * @return non-empty-string
     */
    public function extId(): string
    {
        return str_pad(
            string: (string) $this->id,
            length: 22,
            pad_string: '0',
            pad_type: STR_PAD_LEFT,
        );
    }

    /**
     * @return non-empty-string
     */
    public function humanUrl(): string
    {
        return "The-Dog-{$this->id}";
    }

    public function summary(): VenueSummary
    {
        return VenueSummary::of(
            extId: $this->extId(),
            name: "The Dog {$this->id}",
            image: $this->images[0] ?? NotRecorded::ForVenue,
            types: $this->types,
            openingHours: $this->openingHours,
        );
    }

    public function details(): VenueDetails
    {
        return VenueDetails::of(
            id: $this->id,
            extId: $this->extId(),
            name: "The Dog {$this->id}",
            humanUrl: $this->humanUrl(),
            town: "Town {$this->townId}",
            lat: $this->lat,
            lng: $this->lng,
            images: array_slice(
                array: $this->images,
                offset: 0,
                length: 7,
                preserve_keys: false,
            ),
            types: $this->types,
            openingHours: $this->openingHours,
            street: $this->street,
            area: NotRecorded::ForVenue,
            publicPhone: NotRecorded::ForVenue,
            website: NotRecorded::ForVenue,
        );
    }

    /**
     * @param array{
     *      types?: list<VenueType>,
     *      townId?: int<1, max>,
     *      lat?: float,
     *      lng?: float,
     *      openingHours?: OpeningHours,
     *      listing?: Listing,
     *      images?: list<non-empty-string>,
     *      street?: non-empty-string,
     * } $changes
     */
    private function with(array $changes): self
    {
        return new self(
            id: $this->id,
            types: $changes['types'] ?? $this->types,
            townId: $changes['townId'] ?? $this->townId,
            lat: $changes['lat'] ?? $this->lat,
            lng: $changes['lng'] ?? $this->lng,
            openingHours: $changes['openingHours'] ?? $this->openingHours,
            listing: $changes['listing'] ?? $this->listing,
            images: $changes['images'] ?? $this->images,
            street: $changes['street'] ?? $this->street,
        );
    }
}
