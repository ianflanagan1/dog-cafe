<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Services\ListVenuePageService;
use App\Venues\ListedVenueJson;
use App\Venues\VenueListPage;
use IanFlanagan\PhpClock\FakeClock;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Tests\Fakes\FakeVenues;
use Tests\Fakes\Instants;
use Tests\Fixtures\StoredVenue;

final class ListVenuePageServiceTest extends TestCase
{
    /** @var array<string, mixed> What the cache holds */
    private array $cached = [];

    /**
     * @return Iterator<non-empty-string, array{mixed}>
     */
    public static function unusableEntries(): Iterator
    {
        yield 'not JSON' => ['['];
        yield 'not text' => [5.5];
        yield 'a venue as an earlier version kept it' => ['[{"ext_id":"a","name":"A","image":null,"types":[{"value":1}],"open_0":null}]'];
    }

    public function test_a_page_is_the_same_from_the_cache_as_from_the_database(): void
    {
        $fakeVenues = $this->threeVenues();

        $read = $this->page(
            fakeVenues: $fakeVenues,
            page: 1,
            openingFilter: OpeningFilter::AnyTime,
        );
        $searches = $fakeVenues->searches;
        $cached = $this->page(
            fakeVenues: $fakeVenues,
            page: 1,
            openingFilter: OpeningFilter::AnyTime,
        );

        $this->assertSame(serialize($read), serialize($cached));
        $this->assertSame($searches, $fakeVenues->searches);
        $this->assertSame(2, $read->totalPages);
        $this->assertCount(2, $read->venues);
    }

    public function test_a_page_past_the_last_is_empty(): void
    {
        $venueListPage = $this->page(
            fakeVenues: $this->threeVenues(),
            page: 3,
            openingFilter: OpeningFilter::AnyTime,
        );

        $this->assertSame(2, $venueListPage->totalPages);
        $this->assertSame([], $venueListPage->venues);
    }

    public function test_venues_open_now_are_never_cached(): void
    {
        $venueListPage = $this->page(
            fakeVenues: $this->threeVenues(),
            page: 1,
            openingFilter: OpeningFilter::OpenNow,
        );

        $this->assertSame(1, $venueListPage->totalPages);
        $this->assertSame(
            ['5:00 pm'],
            array_column(
                array: array_map(ListedVenueJson::encode(...), $venueListPage->venues),
                column_key: 'change_time',
            ),
        );
        $this->assertSame([], $this->cached);
    }

    #[DataProvider('unusableEntries')]
    public function test_a_cache_entry_that_holds_no_venues_is_replaced(mixed $entry): void
    {
        $fakeVenues = $this->threeVenues();
        $this->assertCount(
            2,
            $this->page(
                fakeVenues: $fakeVenues,
                page: 1,
                openingFilter: OpeningFilter::AnyTime,
            )->venues,
        );
        $this->cached = array_fill_keys(array_keys($this->cached), $entry);

        $this->assertCount(
            2,
            $this->page(
                fakeVenues: $fakeVenues,
                page: 1,
                openingFilter: OpeningFilter::AnyTime,
            )->venues,
        );
        $this->assertNotContains($entry, $this->cached);
    }

    /**
     * @param int<1, max> $page
     */
    private function page(FakeVenues $fakeVenues, int $page, OpeningFilter $openingFilter): VenueListPage
    {
        $cache = self::createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(fn (string $key): mixed => $this->cached[$key] ?? null);
        $cache->method('set')->willReturnCallback(function (string $key, mixed $value): bool {
            $this->cached[$key] = $value;
            return true;
        });

        return new ListVenuePageService(
            cache: $cache,
            venues: $fakeVenues,
            clock: new FakeClock(Instants::utc('2026-01-09 14:30:15')),
        )->get(
            townId: 1,
            page: $page,
            pageSize: 2,
            types: [],
            openingFilter: $openingFilter,
            venueOrderBy: VenueOrderBy::Smart,
        );
    }

    /**
     * One of them is open on Friday, when these tests look.
     */
    private function threeVenues(): FakeVenues
    {
        return new FakeVenues([
            StoredVenue::numbered(1),
            StoredVenue::numbered(2)->withImages(['2.jpg'])->openOn(
                day: 5,
                opens: '09:00',
                closes: '17:00',
            ),
            StoredVenue::numbered(3),
        ]);
    }
}
