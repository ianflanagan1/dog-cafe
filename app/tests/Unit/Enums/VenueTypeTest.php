<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\VenueType;
use PHPUnit\Framework\TestCase;

final class VenueTypeTest extends TestCase
{
    public function test_types_are_read_from_comma_separated_names_in_their_order(): void
    {
        $this->assertSame(
            [VenueType::Bar, VenueType::Cafe],
            VenueType::fromCommaSeparatedString('bar,Cafe'),
        );
    }

    public function test_a_name_of_no_type_is_left_out(): void
    {
        $this->assertSame([VenueType::Cafe], VenueType::fromCommaSeparatedString('zoo,cafe'));
    }

    public function test_no_names_give_no_types(): void
    {
        $this->assertSame([], VenueType::fromCommaSeparatedString(''));
    }

    public function test_a_type_is_its_number_in_json(): void
    {
        $this->assertSame(
            '[1,3]',
            json_encode(
                value: [VenueType::Cafe, VenueType::Bar],
                flags: JSON_THROW_ON_ERROR,
            ),
        );
    }
}
