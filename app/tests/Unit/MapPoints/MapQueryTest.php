<?php

declare(strict_types=1);

namespace Tests\Unit\MapPoints;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Errors\Error;
use App\MapPoints\MapQuery;
use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MapQueryTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{string, list<string>}>
     */
    public static function invalidQueries(): Iterator
    {
        yield 'nothing' => [
            '',
            ['`lat1` is required', '`lat2` is required', '`lng1` is required', '`lng2` is required', '`zoom` is required'],
        ];
        yield 'a latitude that is no number' => [
            'lat1=north&lat2=52&lng1=-1&lng2=0&zoom=16',
            ['Value given for `lat1` is not valid'],
        ];
        yield 'latitudes past the poles' => [
            'lat1=-90.1&lat2=90.1&lng1=-1&lng2=0&zoom=16',
            ["`lat1` can't be smaller than -90", "`lat2` can't be larger than 90"],
        ];
        yield 'longitudes past the date line' => [
            'lat1=51&lat2=52&lng1=-180.1&lng2=180.1&zoom=16',
            ["`lng1` can't be smaller than -180", "`lng2` can't be larger than 180"],
        ];
        yield 'a zoom out of range' => ['lat1=51&lat2=52&lng1=-1&lng2=0&zoom=-1', ["`zoom` can't be smaller than 0"]];
        yield 'a zoom too close' => ['lat1=51&lat2=52&lng1=-1&lng2=0&zoom=23', ["`zoom` can't be larger than 22"]];
        yield 'a zoom between two' => ['lat1=51&lat2=52&lng1=-1&lng2=0&zoom=1.5', ['Value given for `zoom` is not valid']];
    }

    public function test_a_map_is_asked_for_by_its_corners_its_zoom_and_its_filters(): void
    {
        $mapQuery = $this->parsed('lat1=51.5&lat2=52&lng1=-1.25&lng2=1e0&zoom=16&types=cafe,bar&open_now=');

        $this->assertSame(
            [51.5, 52.0, -1.25, 1.0, 16],
            [$mapQuery->lat1, $mapQuery->lat2, $mapQuery->lng1, $mapQuery->lng2, $mapQuery->zoom],
        );
        $this->assertSame(
            [VenueType::Cafe, VenueType::Bar],
            $mapQuery->venueFilters->types->items,
        );
        $this->assertSame(OpeningFilter::OpenNow, $mapQuery->venueFilters->openingFilter);
    }

    public function test_the_equator_the_meridian_and_the_whole_world_are_on_the_map(): void
    {
        $mapQuery = $this->parsed('lat1=0&lat2=0.0&lng1=0&lng2=-0&zoom=0');

        $this->assertSame(0.0, $mapQuery->lat1 + $mapQuery->lat2 + $mapQuery->lng1 + $mapQuery->lng2);
        $this->assertSame(0, $mapQuery->zoom);
    }

    public function test_the_edges_of_the_map_are_on_it(): void
    {
        $mapQuery = $this->parsed('lat1=-90&lat2=90&lng1=-180&lng2=180&zoom=22');

        $this->assertSame(
            [-90.0, 90.0, -180.0, 180.0, 22],
            [$mapQuery->lat1, $mapQuery->lat2, $mapQuery->lng1, $mapQuery->lng2, $mapQuery->zoom],
        );
    }

    /**
     * @param list<string> $messages
     */
    #[DataProvider('invalidQueries')]
    public function test_a_query_for_nowhere_is_refused_with_every_reason(string $query, array $messages): void
    {
        $result = MapQuery::parse(RequestFields::fromUrlEncoded($query));

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(
            $messages,
            $result->error->errors->map(static fn (Error $error): string => $error->message)->items,
        );
    }

    private function parsed(string $query): MapQuery
    {
        $result = MapQuery::parse(RequestFields::fromUrlEncoded($query));
        $this->assertInstanceOf(Success::class, $result);

        return $result->value;
    }
}
