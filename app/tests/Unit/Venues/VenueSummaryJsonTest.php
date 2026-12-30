<?php

declare(strict_types=1);

namespace Tests\Unit\Venues;

use App\Enums\VenueType;
use App\Venues\VenueSummaryJson;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\StoredVenue;

final class VenueSummaryJsonTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function unreadable(): Iterator
    {
        yield 'not JSON' => ['['];
        yield 'not a list' => ['{"a":[]}'];
        yield 'not a venue' => ['[1]'];
        yield 'no ID' => ['[{"name":"A","image":null,"types":[1],"hours":[]}]'];
        yield 'no name' => ['[{"ext_id":"a","image":null,"types":[1],"hours":[]}]'];
        yield 'an empty name' => ['[{"ext_id":"a","name":"","image":null,"types":[1],"hours":[]}]'];
        yield 'a name that is a number' => ['[{"ext_id":"a","name":1,"image":null,"types":[1],"hours":[]}]'];
        yield 'no types' => ['[{"ext_id":"a","name":"A","image":null,"hours":[]}]'];
        yield 'a type there is not' => ['[{"ext_id":"a","name":"A","image":null,"types":[1,9],"hours":[]}]'];
        yield 'a type that is text' => ['[{"ext_id":"a","name":"A","image":null,"types":["1"],"hours":[]}]'];
        yield 'no hours' => ['[{"ext_id":"a","name":"A","image":null,"types":[1]}]'];
        yield 'hours that are not a day' => [self::withHours('1')];
        yield 'hours on no day' => [self::withHours('{"opens":"09:00","closes":"17:00"}')];
        yield 'hours on a day that is text' => [self::withHours('{"day":"1","opens":"09:00","closes":"17:00"}')];
        yield 'hours before the first day' => [self::withHours('{"day":-1,"opens":"09:00","closes":"17:00"}')];
        yield 'hours after the last day' => [self::withHours('{"day":7,"opens":"09:00","closes":"17:00"}')];
        yield 'a day without its closing time' => [self::withHours('{"day":1,"opens":"09:00"}')];
        yield 'a day without its opening time' => [self::withHours('{"day":1,"closes":"17:00"}')];
    }

    public function test_venues_are_read_as_they_were_written(): void
    {
        $venues = ImmutableList::fromArray([
            StoredVenue::numbered(1)
                ->withTypes([VenueType::Cafe, VenueType::Bar])
                ->withImages(['1.jpg'])
                ->openOn(
                    day: 0,
                    opens: '09:00',
                    closes: '17:00',
                )
                ->openOn(
                    day: 6,
                    opens: '12:00',
                    closes: '00:00',
                )
                ->summary(),
            StoredVenue::numbered(2)->withTypes([])->summary(),
        ]);

        $this->assertSame(serialize($venues), serialize(VenueSummaryJson::decode(VenueSummaryJson::encode($venues))));
    }

    #[DataProvider('unreadable')]
    public function test_json_of_anything_else_gives_no_venues(string $json): void
    {
        $this->assertNotInstanceOf(ImmutableList::class, VenueSummaryJson::decode($json));
    }

    private static function withHours(string $hours): string
    {
        return '[{"ext_id":"a","name":"A","image":null,"types":[1],"hours":[' . $hours . ']}]';
    }
}
