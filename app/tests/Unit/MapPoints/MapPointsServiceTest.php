<?php

declare(strict_types=1);

namespace Tests\Unit\MapPoints;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\MapPoints\MapCacheFileManager;
use App\MapPoints\MapPointJson;
use App\MapPoints\MapPointsService;
use App\MapPoints\ZoomedOutPoints;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeVenues;
use Tests\Fakes\Instants;
use Tests\Fixtures\StoredVenue;
use Tests\Fixtures\TemporaryDirectory;

final class MapPointsServiceTest extends TestCase
{
    private const array CACHED_POINT = [1, 51.5, -0.2, 'cached'];

    private const array VENUE_POINT = [1, 51.5, -0.1391598, '0000000000000000000001'];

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

    /**
     * @return Iterator<non-empty-string, array{ZoomedOutPoints, int<0, 22>, list<int|float|string>}>
     */
    public static function zooms(): Iterator
    {
        yield 'zoomed out further than there are files for' => [ZoomedOutPoints::FromCacheFiles, 0, self::CACHED_POINT];
        yield 'the closest zoom with files' => [ZoomedOutPoints::FromCacheFiles, 12, self::CACHED_POINT];
        yield 'closer than there are files for' => [ZoomedOutPoints::FromCacheFiles, 13, self::VENUE_POINT];
        yield 'zoomed out, where there are no files' => [ZoomedOutPoints::FromDatabase, 5, self::VENUE_POINT];
    }

    /**
     * @param int<0, 22> $zoom
     * @param list<int|float|string> $point
     */
    #[DataProvider('zooms')]
    public function test_points_come_from_the_cache_files_when_zoomed_out_and_there_are_any(ZoomedOutPoints $zoomedOutPoints, int $zoom, array $point): void
    {
        $types = VenueType::typesToString(ImmutableList::fromArray(VenueType::cases()));
        $this->temporaryDirectory->write("map/zoom=2//types={$types}//lat=49/lng=-9", '[[1,51.5,-0.2,"cached"]]');
        $this->temporaryDirectory->write("map/zoom=12//types={$types}//lat=51/lng=-1", '[[1,51.5,-0.2,"cached"]]');

        $this->assertSame(
            [$point],
            $this->points(
                zoomedOutPoints: $zoomedOutPoints,
                zoom: $zoom,
                venues: [StoredVenue::numbered(1)],
            ),
        );
    }

    public function test_venues_at_one_place_are_a_cluster_until_the_map_is_close(): void
    {
        $venues = [StoredVenue::numbered(1), StoredVenue::numbered(2)];

        $this->assertCount(
            1,
            $this->points(
                zoomedOutPoints: ZoomedOutPoints::FromDatabase,
                zoom: 14,
                venues: $venues,
            ),
        );
        $this->assertCount(
            2,
            $this->points(
                zoomedOutPoints: ZoomedOutPoints::FromDatabase,
                zoom: 15,
                venues: $venues,
            ),
        );
    }

    /**
     * @param int<0, 22> $zoom
     * @param list<StoredVenue> $venues
     * @return list<list<int|float|string|list<float>>>
     */
    private function points(ZoomedOutPoints $zoomedOutPoints, int $zoom, array $venues): array
    {
        return new MapPointsService(
            zoomedOutPoints: $zoomedOutPoints,
            venues: new FakeVenues(ImmutableList::fromArray($venues)),
            clock: new FakeClock(Instants::utc('2026-01-09 14:30:15')),
            mapCacheFileManager: new MapCacheFileManager(new LocalFiles(), $this->temporaryDirectory->path),
        )->get(
            lat1: 51.2,
            lat2: 51.8,
            lng1: -0.5,
            lng2: -0.1,
            types: ImmutableList::fromArray(VenueType::cases()),
            openingFilter: OpeningFilter::AnyTime,
            zoom: $zoom,
        )->map(MapPointJson::encode(...))->items;
    }
}
