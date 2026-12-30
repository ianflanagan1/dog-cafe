<?php

declare(strict_types=1);

namespace Tests\Unit\Towns;

use App\Towns\Town;
use App\Towns\TownJson;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TownJsonTest extends TestCase
{
    private const array BATH = [
        'id'             => 2,
        'name'           => 'Bath',
        'name_url'       => 'Bath',
        'name_url_lower' => 'bath',
        'name_search'    => 'bath',
        'county'         => 'Somerset',
        'venue_count'    => 3,
        'lat'            => 51.38,
        'lng'            => -2.36,
    ];

    /**
     * @return Iterator<non-empty-string, array{mixed}>
     */
    public static function otherJson(): Iterator
    {
        yield 'no array' => [null];
        yield 'an ID of zero' => [['id' => 0] + self::BATH];
        yield 'an ID that is text' => [['id' => '2'] + self::BATH];
        yield 'an empty name' => [['name' => ''] + self::BATH];
        yield 'a name that is a number' => [['name' => 5] + self::BATH];
        yield 'no name for URLs' => [['name_url' => null] + self::BATH];
        yield 'no lower-case name for URLs' => [['name_url_lower' => null] + self::BATH];
        yield 'no name to search' => [['name_search' => null] + self::BATH];
        yield 'no county' => [['county' => null] + self::BATH];
        yield 'no count of venues' => [['venue_count' => null] + self::BATH];
        yield 'a latitude that is text' => [['lat' => '51.38'] + self::BATH];
        yield 'no longitude' => [['lng' => null] + self::BATH];
    }

    public function test_a_town_is_written_as_it_was_read(): void
    {
        $town = TownJson::decode(self::BATH);

        $this->assertInstanceOf(Town::class, $town);
        $this->assertSame(self::BATH, TownJson::encode($town));
    }

    public function test_a_whole_number_of_degrees_is_read_too(): void
    {
        $town = TownJson::decode(['lat' => 51, 'lng' => -2] + self::BATH);

        $this->assertSame(
            [51.0, -2.0],
            [$town?->lat, $town?->lng],
        );
    }

    #[DataProvider('otherJson')]
    public function test_anything_else_is_no_town(mixed $json): void
    {
        $this->assertNotInstanceOf(Town::class, TownJson::decode($json));
    }
}
