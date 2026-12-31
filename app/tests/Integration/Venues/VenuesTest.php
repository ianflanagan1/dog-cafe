<?php

declare(strict_types=1);

namespace Tests\Integration\Venues;

use App\Enums\Locality;
use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Framework\Support\Json;
use App\MapPoints\MapBounds;
use App\OpeningHours\LocalTime;
use App\Venues\Among;
use App\Venues\InRectangle;
use App\Venues\InTown;
use App\Venues\SqlVenues;
use App\Venues\VenueArea;
use App\Venues\VenueLocation;
use App\Venues\Venues;
use App\Venues\VenueSearch;
use App\Venues\VenueSummary;
use Closure;
use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpDatabase\SqlNull;
use IanFlanagan\PhpDatabase\Statement;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Iterator;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\FakeVenues;
use Tests\Fakes\Instants;
use Tests\Fixtures\Listing;
use Tests\Fixtures\StoredVenue;
use Tests\Integration\TestDatabase;
use UnexpectedValueException;

/**
 * What every Venues promises.
 */
#[Group('integration')]
final class VenuesTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{Closure(list<StoredVenue>): Venues}>
     */
    public static function implementations(): Iterator
    {
        yield 'SQL' => [self::sqlVenues(...)];
        yield 'fake' => [self::fakeVenues(...)];
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string, non-empty-string}>
     */
    public static function unreadableImages(): Iterator
    {
        yield 'one filename' => ['"1.jpg"', 'The column images is not a list'];
        yield 'an empty filename' => ['["1.jpg",""]', 'The column images has something other than filenames'];
        yield 'a number' => ['[1]', 'The column images has something other than filenames'];
    }

    /**
     * @param Closure(list<StoredVenue>): Venues $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_venue_is_found_whole_by_its_external_id_and_its_address(Closure $implementation): void
    {
        $storedVenue = StoredVenue::numbered(2)
            ->withTypes([VenueType::Restaurant, VenueType::Bar])
            ->withStreet("1 St John's Rd")
            ->withImages(['1.jpg', '2.jpg', '3.jpg', '4.jpg', '5.jpg', '6.jpg', '7.jpg', '8.jpg'])
            ->openOn(
                day: 0,
                opens: '09:05',
                closes: '17:30',
            )
            ->openOn(
                day: 6,
                opens: '12:00',
                closes: '00:00',
            );
        $venues = $implementation([StoredVenue::numbered(1), $storedVenue]);

        $this->assertSame(
            serialize($storedVenue->details()),
            serialize($venues->findDetailsByExtId($storedVenue->extId())),
        );
        $this->assertSame(serialize($storedVenue->details()), serialize($venues->findDetailsByHumanUrl('The-Dog-2')));
        $this->assertSame(serialize($storedVenue->summary()), serialize($venues->findSummary($storedVenue->extId())));
        $this->assertSame(2, $venues->findId($storedVenue->extId()));
    }

    /**
     * @param Closure(list<StoredVenue>): Venues $implementation
     */
    #[DataProvider('implementations')]
    public function test_no_venue_is_found_by_a_name_none_has(Closure $implementation): void
    {
        $venues = $implementation([StoredVenue::numbered(1)]);

        $this->assertNull($venues->findDetailsByExtId('eef4d94e4a779554c6a3b9'));
        $this->assertNull($venues->findDetailsByHumanUrl('The-Cat'));
        $this->assertNull($venues->findSummary('eef4d94e4a779554c6a3b9'));
        $this->assertNull($venues->findId('eef4d94e4a779554c6a3b9'));
    }

    /**
     * @param Closure(list<StoredVenue>): Venues $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_towns_venues_are_given_a_page_at_a_time_without_those_closed_for_good(Closure $implementation): void
    {
        $venues = $implementation([
            StoredVenue::numbered(5),
            StoredVenue::numbered(2)->withTown(2),
            StoredVenue::numbered(3)->closedForGood(),
            StoredVenue::numbered(4),
            StoredVenue::numbered(1),
        ]);
        $venueSearch = self::anyTime(venueArea: InTown::of(1), types: []);

        $this->assertSame(3, $venues->count($venueSearch));
        $this->assertSame(
            [5, 4],
            self::page(
                venues: $venues,
                venueSearch: $venueSearch,
                page: 1,
            ),
        );
        $this->assertSame(
            [1],
            self::page(
                venues: $venues,
                venueSearch: $venueSearch,
                page: 2,
            ),
        );
        $this->assertSame(
            [],
            self::page(
                venues: $venues,
                venueSearch: $venueSearch,
                page: 3,
            ),
        );
    }

    /**
     * @param Closure(list<StoredVenue>): Venues $implementation
     */
    #[DataProvider('implementations')]
    public function test_favourites_are_found_even_once_closed_for_good(Closure $implementation): void
    {
        $venues = $implementation([
            StoredVenue::numbered(1),
            StoredVenue::numbered(2)->closedForGood(),
            StoredVenue::numbered(3),
        ]);

        $this->assertSame(
            [2, 3],
            self::page(
                venues: $venues,
                venueSearch: self::anyTime(
                    venueArea: self::among([3, 2]),
                    types: [],
                ),
                page: 1,
            ),
        );
        $this->assertSame(
            0,
            $venues->count(self::anyTime(venueArea: self::among([]), types: [])),
        );
    }

    /**
     * @param Closure(list<StoredVenue>): Venues $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_venue_of_any_of_the_types_is_found_and_every_type_is_the_same_as_none(Closure $implementation): void
    {
        $venues = $implementation([
            StoredVenue::numbered(1)->withTypes([VenueType::Cafe]),
            StoredVenue::numbered(2)->withTypes([VenueType::Restaurant]),
            StoredVenue::numbered(3)->withTypes([VenueType::Restaurant, VenueType::Bar]),
            StoredVenue::numbered(4)->withTypes([]),
        ]);

        $this->assertSame(
            [1, 3],
            self::page(
                venues: $venues,
                venueSearch: self::anyTime(
                    venueArea: InTown::of(1),
                    types: [VenueType::Cafe, VenueType::Bar],
                ),
                page: 1,
            ),
        );
        $this->assertSame(
            4,
            $venues->count(self::anyTime(venueArea: InTown::of(1), types: [])),
        );
        $this->assertSame(
            4,
            $venues->count(self::anyTime(InTown::of(1), VenueType::cases())),
        );
    }

    /**
     * @param Closure(list<StoredVenue>): Venues $implementation
     */
    #[DataProvider('implementations')]
    public function test_only_venues_open_at_the_time_are_found_when_asked_for(Closure $implementation): void
    {
        // The search is on Friday at 14:30
        $venues = $implementation([
            StoredVenue::numbered(1)->openOn(
                day: 5,
                opens: '14:30',
                closes: '17:00',
            ),
            StoredVenue::numbered(2)->openOn(
                day: 5,
                opens: '14:31',
                closes: '17:00',
            ),
            StoredVenue::numbered(3)->openOn(
                day: 4,
                opens: '09:00',
                closes: '17:00',
            ),
            StoredVenue::numbered(4),
            StoredVenue::numbered(5)->openOn(
                day: 5,
                opens: '09:00',
                closes: '14:30',
            ),
        ]);

        $this->assertSame(
            [1],
            self::page(
                venues: $venues,
                venueSearch: VenueSearch::of(
                    venueArea: InTown::of(1),
                    types: ImmutableList::empty(),
                    openingFilter: OpeningFilter::OpenNow,
                    localTime: self::fridayAt1430(),
                ),
                page: 1,
            ),
        );
    }

    /**
     * @param Closure(list<StoredVenue>): Venues $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_venue_that_closes_at_midnight_or_later_is_open_until_then(Closure $implementation): void
    {
        $venues = $implementation([
            StoredVenue::numbered(1)->openOn(
                day: 6,
                opens: '12:00',
                closes: '00:00',
            ),
            StoredVenue::numbered(2)->openOn(
                day: 6,
                opens: '12:00',
                closes: '01:00',
            ),
            StoredVenue::numbered(3)->openOn(
                day: 0,
                opens: '12:00',
                closes: '01:00',
            ),
        ]);

        // From Saturday to Monday
        $this->assertSame(
            [],
            self::openAt($venues, '2026-01-10 00:30:00'),
        );
        $this->assertSame(
            [1, 2],
            self::openAt($venues, '2026-01-10 23:59:59'),
        );
        $this->assertSame(
            [2],
            self::openAt($venues, '2026-01-11 00:00:00'),
        );
        $this->assertSame(
            [],
            self::openAt($venues, '2026-01-11 01:00:00'),
        );
        $this->assertSame(
            [3],
            self::openAt($venues, '2026-01-12 00:59:00'),
        );
    }

    /**
     * @param Closure(list<StoredVenue>): Venues $implementation
     */
    #[DataProvider('implementations')]
    public function test_the_venues_in_a_rectangle_are_located_from_north_to_south(Closure $implementation): void
    {
        $venues = $implementation([
            StoredVenue::numbered(1)->at(lat: 51.25, lng: -0.5),
            StoredVenue::numbered(2)->at(lat: 51.75, lng: 0.123456),
            StoredVenue::numbered(3)->at(lat: 52.5, lng: 0.0),
            StoredVenue::numbered(4)->at(lat: 51.5, lng: 1.5),
            StoredVenue::numbered(5)->at(lat: 51.5, lng: 0.0)->closedForGood(),
        ]);

        $this->assertSame(
            [['2', 51.75, 0.123456], ['1', 51.25, -0.5]],
            $venues->locations(self::anyTime(
                venueArea: InRectangle::of(MapBounds::of(
                    latMin: 51.0,
                    latMax: 52.0,
                    lngMin: -1.0,
                    lngMax: 1.0,
                )),
                types: [],
            ))->map(
                static fn (VenueLocation $venueLocation): array => [ltrim($venueLocation->extId, '0'), $venueLocation->lat, $venueLocation->lng],
            )->items,
        );
    }

    public function test_a_day_with_only_one_of_its_two_times_counts_as_closed(): void
    {
        $postgresDatabase = TestDatabase::withEmptyTables();
        self::insert(
            postgresDatabase: $postgresDatabase,
            storedVenue: StoredVenue::numbered(1)->openOn(
                day: 1,
                opens: '09:00',
                closes: '17:00',
            ),
            position: 1,
        );
        $this->assertSame(
            [['id' => 1]],
            TestDatabase::rows(
                database: $postgresDatabase,
                sql: "UPDATE venue SET close_1 = NULL, open_2 = NULL, close_2 = '17:00' RETURNING id",
            ),
        );

        $this->assertSame(
            [],
            new SqlVenues($postgresDatabase)->findSummary(StoredVenue::numbered(1)->extId())?->openingHours->byDay,
        );
    }

    public function test_a_venues_area_phone_and_website_are_read(): void
    {
        $venueDetails = self::sqlVenueWith("area = 'Oldfield', public_phone = '01225', website = 'https://dog.example'")
            ->findDetailsByHumanUrl('The-Dog-1');

        $this->assertSame('Oldfield', $venueDetails?->area);
        $this->assertSame('01225', $venueDetails->publicPhone);
        $this->assertSame('https://dog.example', $venueDetails->website);
    }

    public function test_images_held_under_names_are_read_in_their_order(): void
    {
        $this->assertSame(
            ['2.jpg', '1.jpg'],
            self::sqlVenueWith("images = '{\"b\":\"2.jpg\",\"a\":\"1.jpg\"}'")->findDetailsByHumanUrl('The-Dog-1')?->images->items,
        );
    }

    /**
     * @param non-empty-string $images
     * @param non-empty-string $message
     */
    #[DataProvider('unreadableImages')]
    public function test_images_that_are_not_filenames_are_refused(string $images, string $message): void
    {
        $venues = self::sqlVenueWith("images = '{$images}'");

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage($message);

        self::fail('It gave ' . get_debug_type($venues->findDetailsByHumanUrl('The-Dog-1')));
    }

    /**
     * No constraint can refuse a read of the app's own table, so a view of this connection alone hides it.
     */
    public function test_a_constraint_broken_while_reading_venues_is_an_error(): void
    {
        $postgresDatabase = TestDatabase::withEmptyTables();
        TestDatabase::execute(
            database: $postgresDatabase,
            sql: 'CREATE DOMAIN pg_temp.venue_id AS integer CONSTRAINT venue_id_known CHECK (VALUE > 1)',
        );
        TestDatabase::execute(
            database: $postgresDatabase,
            sql: "CREATE TEMPORARY VIEW venue AS SELECT 1::pg_temp.venue_id AS id, 'a' AS ext_id",
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Reading venues broke the constraint venue_id_known');

        self::fail('It gave ' . get_debug_type(new SqlVenues($postgresDatabase)->findId('a')));
    }

    /**
     * The IDs of the venues on the page, of two each.
     *
     * @param int<1, max> $page
     * @return list<int>
     */
    private static function page(Venues $venues, VenueSearch $venueSearch, int $page): array
    {
        return $venues->page(
            venueSearch: $venueSearch,
            venueOrderBy: VenueOrderBy::Smart,
            page: $page,
            pageSize: 2,
        )->map(static fn (VenueSummary $venueSummary): int => (int) $venueSummary->extId)->items;
    }

    /**
     * @param list<VenueType> $types
     */
    private static function anyTime(VenueArea $venueArea, array $types): VenueSearch
    {
        return VenueSearch::of(
            venueArea: $venueArea,
            types: ImmutableList::fromArray($types),
            openingFilter: OpeningFilter::AnyTime,
            localTime: self::fridayAt1430(),
        );
    }

    /**
     * @param non-empty-string $dateTime
     * @return list<int>
     */
    private static function openAt(Venues $venues, string $dateTime): array
    {
        return self::page(
            venues: $venues,
            venueSearch: VenueSearch::of(
                venueArea: InTown::of(1),
                types: ImmutableList::empty(),
                openingFilter: OpeningFilter::OpenNow,
                localTime: LocalTime::at(Instants::utc($dateTime), Locality::UnitedKingdom),
            ),
            page: 1,
        );
    }

    private static function fridayAt1430(): LocalTime
    {
        return LocalTime::at(Instants::utc('2026-01-09 14:30:00'), Locality::UnitedKingdom);
    }

    /**
     * @param list<StoredVenue> $venues
     */
    private static function sqlVenues(array $venues): Venues
    {
        $postgresDatabase = TestDatabase::withEmptyTables();

        foreach ($venues as $position => $venue) {
            self::insert(
                postgresDatabase: $postgresDatabase,
                storedVenue: $venue,
                position: $position,
            );
        }

        return new SqlVenues($postgresDatabase);
    }

    /**
     * Venue 1 alone, once its row has the columns that the SQL sets.
     */
    private static function sqlVenueWith(string $columns): Venues
    {
        $postgresDatabase = TestDatabase::withEmptyTables();
        self::insert(
            postgresDatabase: $postgresDatabase,
            storedVenue: StoredVenue::numbered(1),
            position: 1,
        );
        TestDatabase::execute($postgresDatabase, "UPDATE venue SET {$columns}");

        return new SqlVenues($postgresDatabase);
    }

    /**
     * @param list<StoredVenue> $venues
     */
    private static function fakeVenues(array $venues): Venues
    {
        return new FakeVenues(ImmutableList::fromArray($venues));
    }

    /**
     * @param list<int<1, max>> $ids
     */
    private static function among(array $ids): Among
    {
        return Among::of(ImmutableList::fromArray($ids));
    }

    private static function isOfType(StoredVenue $storedVenue, VenueType $venueType): bool
    {
        return $storedVenue->types->some(static fn (VenueType $type): bool => $type === $venueType);
    }

    private static function insert(PostgresDatabase $postgresDatabase, StoredVenue $storedVenue, int $position): void
    {
        $columns = [
            'id'            => $storedVenue->id,
            'ext_id'        => $storedVenue->extId(),
            'name'          => $storedVenue->summary()->name,
            'human_url'     => $storedVenue->humanUrl(),
            'town_id'       => $storedVenue->townId,
            'town'          => $storedVenue->details()->town,
            'lat'           => $storedVenue->lat,
            'lng'           => $storedVenue->lng,
            'image'         => $storedVenue->images->first() ?? SqlNull::Null,
            'images'        => $storedVenue->images->isEmpty() ? SqlNull::Null : Json::of($storedVenue->images->items),
            'is_cafe'       => self::isOfType($storedVenue, VenueType::Cafe),
            'is_restaurant' => self::isOfType($storedVenue, VenueType::Restaurant),
            'is_bar'        => self::isOfType($storedVenue, VenueType::Bar),
            'street'        => is_string($storedVenue->street) ? $storedVenue->street : SqlNull::Null,
            'smart_sort'    => $position,
            'active'        => $storedVenue->listing === Listing::Current,
        ];

        foreach ($storedVenue->openingHours->byDay as $day => $openBetween) {
            $columns["open_{$day}"] = $openBetween->opens;
            $columns["close_{$day}"] = $openBetween->closes;
        }

        $names = ImmutableList::fromArray(array_keys($columns));
        $result = $postgresDatabase->execute(Statement::of(
            sql: 'INSERT INTO venue (' . ImmutableList::join($names, ', ') . ') OVERRIDING SYSTEM VALUE
                VALUES (:' . ImmutableList::join($names, ', :') . ')',
            parameters: $columns,
        ));

        if (!$result instanceof Success) {
            throw new LogicException('The venue was not saved');
        }
    }
}
