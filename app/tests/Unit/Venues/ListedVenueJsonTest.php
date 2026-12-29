<?php

declare(strict_types=1);

namespace Tests\Unit\Venues;

use App\Enums\Locality;
use App\Enums\VenueType;
use App\OpeningHours\LocalTime;
use App\Venues\ListedVenue;
use App\Venues\ListedVenueJson;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Instants;
use Tests\Fixtures\StoredVenue;

final class ListedVenueJsonTest extends TestCase
{
    public function test_a_venue_has_the_fields_the_frontend_reads_with_its_types_as_numbers(): void
    {
        $storedVenue = StoredVenue::numbered(1)
            ->withTypes([VenueType::Cafe, VenueType::Bar])
            ->withImages(['1.jpg'])
            ->openOn(
                day: 5,
                opens: '09:00',
                closes: '17:00',
            );
        $friday = LocalTime::at(Instants::utc('2026-01-09 14:30:00'), Locality::UnitedKingdom);

        $this->assertSame(
            [
                'ext_id'      => $storedVenue->extId(),
                'name'        => 'The Dog 1',
                'image'       => '1.jpg',
                'types'       => [1, 3],
                'open'        => true,
                'change_time' => '5:00 pm',
            ],
            ListedVenueJson::encode(ListedVenue::at($storedVenue->summary(), $friday)),
        );
    }
}
