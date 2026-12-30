<?php

declare(strict_types=1);

namespace Tests\Unit\MapPoints;

use App\Enums\Locality;
use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Support\Json;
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

    /**
     * The latitude and longitude of each point
     *
     * @return list<list<float>>
     */
    private function places(OpeningFilter $openingFilter): array
    {
        return new MapCacheFileManager(new LocalFiles(), $this->temporaryDirectory->path)->getPoints(
            lat1: 51.2,
            lat2: 51.8,
            lng1: -0.9,
            lng2: 0.9,
            types: ImmutableList::fromArray(VenueType::cases()),
            openingFilter: $openingFilter,
            localTime: LocalTime::at(Instants::utc('2026-01-09 14:30:15'), Locality::UnitedKingdom),
            zoom: 5,
            latChunkSize: 1.0,
            lngChunkSize: 1.0,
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
