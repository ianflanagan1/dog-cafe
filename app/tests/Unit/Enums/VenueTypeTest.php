<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\VenueType;
use App\Framework\Support\Json;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class VenueTypeTest extends TestCase
{
    public function test_types_are_read_from_comma_separated_names_in_their_order(): void
    {
        $this->assertSame(
            [VenueType::Bar, VenueType::Cafe],
            VenueType::fromCommaSeparatedString('bar,Cafe')->items,
        );
    }

    public function test_a_name_of_no_type_is_left_out(): void
    {
        $this->assertSame([VenueType::Cafe], VenueType::fromCommaSeparatedString('zoo,cafe')->items);
    }

    public function test_no_names_give_no_types(): void
    {
        $this->assertSame([], VenueType::fromCommaSeparatedString('')->items);
    }

    public function test_a_type_is_its_number_in_json(): void
    {
        $this->assertSame(
            '[1,3]',
            Json::of([VenueType::Cafe, VenueType::Bar]),
        );
    }

    public function test_types_are_written_as_their_numbers_and_none_as_every_types(): void
    {
        $this->assertSame(
            '31',
            VenueType::typesToString(ImmutableList::fromArray([VenueType::Bar, VenueType::Cafe])),
        );
        $this->assertSame('123', VenueType::typesToString(ImmutableList::empty()));
    }

    public function test_each_type_has_a_css_class_of_its_own(): void
    {
        $this->assertSame(
            ['cafe', 'restaurant', 'bar'],
            ImmutableList::fromArray(VenueType::cases())->map(
                static fn (VenueType $venueType): string => $venueType->cssClass(),
            )->items,
        );
    }
}
