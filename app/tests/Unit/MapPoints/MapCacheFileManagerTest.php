<?php

declare(strict_types=1);

namespace Tests\Unit\MapPoints;

use App\Enums\Locality;
use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Support\Json;
use App\MapPoints\MapBounds;
use App\MapPoints\MapCacheFileManager;
use App\MapPoints\MapPoint;
use App\OpeningHours\LocalTime;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\Instants;
use Tests\Fixtures\TemporaryDirectory;
use UnexpectedValueException;

final class MapCacheFileManagerTest extends TestCase
{
    private TemporaryDirectory $temporaryDirectory;

    #[Override]
    protected function setUp(): void
    {
        $this->temporaryDirectory = TemporaryDirectory::create();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->temporaryDirectory->delete();
    }

    public function test_the_points_of_every_chunk_that_overlaps_the_rectangle_are_given_if_they_are_in_it(): void
    {
        $this->write('zoom=5//types=' . $this->types() . '//lat=51/lng=-1', '[[1,51.5,-0.5,"a"],[1,51.9,-0.1,"b"]]');
        $this->write('zoom=5//types=' . $this->types() . '//lat=51/lng=0', '[[1,51.5,0.5,"c"]]');

        $this->assertSame(
            [[51.5, -0.5], [51.5, 0.5]],
            $this->places(OpeningFilter::AnyTime),
        );
    }

    public function test_a_chunk_with_no_file_has_no_points(): void
    {
        $this->assertSame([], $this->places(OpeningFilter::AnyTime));
    }

    public function test_venues_open_now_come_from_the_last_time_one_opened_or_closed(): void
    {
        $this->write('relevantTimes_' . $this->types() . '_5', '["00:00","09:00","14:00","17:00"]');
        $this->write('zoom=5//types=' . $this->types() . '/opennow=5_14:00/lat=51/lng=-1', '[[1,51.5,-0.5,"a"]]');

        $this->assertSame(
            [[51.5, -0.5]],
            $this->places(OpeningFilter::OpenNow),
        );
    }

    public function test_after_the_last_time_of_the_day_venues_open_now_come_from_it(): void
    {
        $this->write('relevantTimes_' . $this->types() . '_5', '["00:00","09:00"]');
        $this->write('zoom=5//types=' . $this->types() . '/opennow=5_09:00/lat=51/lng=-1', '[[1,51.5,-0.5,"a"]]');

        $this->assertSame(
            [[51.5, -0.5]],
            $this->places(OpeningFilter::OpenNow),
        );
    }

    public function test_a_list_of_something_else_than_times_is_an_error(): void
    {
        $this->write('relevantTimes_' . $this->types() . '_5', '["00:00",9]');
        $this->expectException(RuntimeException::class);

        self::fail('It gave ' . Json::of($this->places(OpeningFilter::OpenNow)));
    }

    public function test_no_list_of_opening_times_is_an_error(): void
    {
        $this->expectException(RuntimeException::class);

        self::fail('It gave ' . Json::of($this->places(OpeningFilter::OpenNow)));
    }

    public function test_a_point_on_the_edge_of_the_rectangle_is_in_it_only_to_the_north(): void
    {
        $this->write(
            path: 'zoom=5//types=' . $this->types() . '//lat=51/lng=-1',
            contents: '[[1,51.2,-0.5,"south"],[1,51.8,-0.5,"north"],[1,51.5,-0.9,"west"]]',
        );
        $this->write('zoom=5//types=' . $this->types() . '//lat=51/lng=0', '[[1,51.5,0.9,"east"]]');

        $this->assertSame(
            [[51.8, -0.5]],
            $this->places(OpeningFilter::AnyTime),
        );
    }

    public function test_chunks_are_laid_out_from_the_corner_of_the_area_covered(): void
    {
        $this->write('zoom=5//types=' . $this->types() . '//lat=50.5/lng=-7.5', '[[1,51.7,-6.15,"a"]]');

        $this->assertSame(
            [[51.7, -6.15]],
            $this->placesIn(
                mapBounds: MapBounds::of(
                    latMin: 51.6,
                    latMax: 51.9,
                    lngMin: -6.2,
                    lngMax: -6.1,
                ),
                chunkSize: 1.5,
            ),
        );
    }

    public function test_a_rectangle_that_starts_outside_the_area_covered_is_read_from_its_corner(): void
    {
        $this->write('zoom=5//types=' . $this->types() . '//lat=49/lng=-9', '[[1,49.2,-8.8,"a"]]');

        $this->assertSame(
            [[49.2, -8.8]],
            $this->placesIn(
                mapBounds: MapBounds::of(
                    latMin: 40.0,
                    latMax: 49.5,
                    lngMin: -20.0,
                    lngMax: -8.5,
                ),
                chunkSize: 1.0,
            ),
        );
    }

    public function test_a_chunk_that_only_touches_the_rectangle_is_not_read(): void
    {
        $this->write('zoom=5//types=' . $this->types() . '//lat=51/lng=-1', '[[1,51.5,-0.5,"a"]]');
        $this->write('zoom=5//types=' . $this->types() . '//lat=52/lng=-1', 'null');
        $this->write('zoom=5//types=' . $this->types() . '//lat=51/lng=0', 'null');

        $this->assertSame(
            [[51.5, -0.5]],
            $this->placesIn(
                mapBounds: MapBounds::of(
                    latMin: 51.2,
                    latMax: 52.0,
                    lngMin: -0.9,
                    lngMax: 0.0,
                ),
                chunkSize: 1.0,
            ),
        );
    }

    public function test_every_point_of_chunks_written_as_objects_is_given_whatever_their_keys(): void
    {
        $this->write('zoom=5//types=' . $this->types() . '//lat=51/lng=-1', '{"a":[1,51.5,-0.5,"a"]}');
        $this->write('zoom=5//types=' . $this->types() . '//lat=51/lng=0', '{"a":[1,51.5,0.5,"b"]}');

        $this->assertSame(
            [[51.5, -0.5], [51.5, 0.5]],
            $this->places(OpeningFilter::AnyTime),
        );
    }

    public function test_a_chunk_that_holds_no_list_is_an_error(): void
    {
        $this->write('zoom=5//types=' . $this->types() . '//lat=51/lng=-1', 'null');
        $this->expectException(UnexpectedValueException::class);

        self::fail('It gave ' . Json::of($this->places(OpeningFilter::AnyTime)));
    }

    public function test_a_chunk_that_cannot_be_read_is_an_error(): void
    {
        $this->write(path: 'zoom=5//types=' . $this->types() . '//lat=51/lng=-1/directory', contents: '');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('NotAFile');

        self::fail('It gave ' . Json::of($this->places(OpeningFilter::AnyTime)));
    }

    public function test_before_the_first_time_of_the_day_venues_open_now_come_from_it(): void
    {
        $this->write('relevantTimes_' . $this->types() . '_5', '["15:00","17:00"]');
        $this->write('zoom=5//types=' . $this->types() . '/opennow=5_15:00/lat=51/lng=-1', '[[1,51.5,-0.5,"a"]]');

        $this->assertSame(
            [[51.5, -0.5]],
            $this->places(OpeningFilter::OpenNow),
        );
    }

    public function test_in_the_minute_of_a_change_venues_open_now_come_from_the_time_before_it(): void
    {
        $this->write('relevantTimes_' . $this->types() . '_5', '["09:00","14:30"]');
        $this->write('zoom=5//types=' . $this->types() . '/opennow=5_09:00/lat=51/lng=-1', '[[1,51.5,-0.5,"a"]]');

        $this->assertSame(
            [[51.5, -0.5]],
            $this->places(OpeningFilter::OpenNow),
        );
    }

    /**
     * The latitude and longitude of each point
     *
     * @return list<list<float>>
     */
    private function places(OpeningFilter $openingFilter): array
    {
        return $this->points(
            mapBounds: MapBounds::of(
                latMin: 51.2,
                latMax: 51.8,
                lngMin: -0.9,
                lngMax: 0.9,
            ),
            openingFilter: $openingFilter,
            chunkSize: 1.0,
        );
    }

    /**
     * @return list<list<float>>
     */
    private function placesIn(MapBounds $mapBounds, float $chunkSize): array
    {
        return $this->points(
            mapBounds: $mapBounds,
            openingFilter: OpeningFilter::AnyTime,
            chunkSize: $chunkSize,
        );
    }

    /**
     * @return list<list<float>>
     */
    private function points(MapBounds $mapBounds, OpeningFilter $openingFilter, float $chunkSize): array
    {
        return new MapCacheFileManager(new LocalFiles(), $this->temporaryDirectory->path)->getPoints(
            lat1: $mapBounds->latMin,
            lat2: $mapBounds->latMax,
            lng1: $mapBounds->lngMin,
            lng2: $mapBounds->lngMax,
            types: ImmutableList::fromArray(VenueType::cases()),
            openingFilter: $openingFilter,
            localTime: LocalTime::at(Instants::utc('2026-01-09 14:30:15'), Locality::UnitedKingdom),
            zoom: 5,
            latChunkSize: $chunkSize,
            lngChunkSize: $chunkSize,
            chunkDecimals: 1,
        )->map(static fn (MapPoint $mapPoint): array => [$mapPoint->lat, $mapPoint->lng])->items;
    }

    private function types(): string
    {
        return VenueType::typesToString(ImmutableList::fromArray(VenueType::cases()));
    }

    private function write(string $path, string $contents): void
    {
        $this->temporaryDirectory->write('map/' . $path, $contents);
    }
}
