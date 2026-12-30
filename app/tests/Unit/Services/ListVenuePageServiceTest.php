<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Services\ListVenuePageService;
use App\Venues\ListedVenue;
use App\Venues\VenueListPage;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCachedTexts;
use Tests\Fakes\FakeVenues;
use Tests\Fakes\Instants;
use Tests\Fixtures\StoredVenue;

final class ListVenuePageServiceTest extends TestCase
{
    private FakeCachedTexts $fakeCachedTexts;

    #[Override]
    protected function setUp(): void
    {
        $this->fakeCachedTexts = new FakeCachedTexts([]);
    }

    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function unusableEntries(): Iterator
    {
        yield 'not JSON' => ['['];
        yield 'a value as an earlier version kept it' => ['i:5;'];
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
        $this->assertCount(2, $read->venues->items);
    }

    public function test_a_page_past_the_last_is_empty(): void
    {
        $venueListPage = $this->page(
            fakeVenues: $this->threeVenues(),
            page: 3,
            openingFilter: OpeningFilter::AnyTime,
        );

        $this->assertSame(2, $venueListPage->totalPages);
        $this->assertSame([], $venueListPage->venues->items);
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
            $venueListPage->venues->map(
                static fn (ListedVenue $listedVenue): string => $listedVenue->availability->changeTime,
            )->items,
        );
        $this->assertSame([], $this->fakeCachedTexts->texts);
    }

    #[DataProvider('unusableEntries')]
    public function test_a_cache_entry_that_holds_no_venues_is_replaced(string $entry): void
    {
        $fakeVenues = $this->threeVenues();
        $this->assertCount(
            2,
            $this->page(
                fakeVenues: $fakeVenues,
                page: 1,
                openingFilter: OpeningFilter::AnyTime,
            )->venues->items,
        );
        $this->fakeCachedTexts->replaceAll($entry);

        $this->assertCount(
            2,
            $this->page(
                fakeVenues: $fakeVenues,
                page: 1,
                openingFilter: OpeningFilter::AnyTime,
            )->venues->items,
        );
        $this->assertNotContains($entry, $this->fakeCachedTexts->texts);
    }

    /**
     * @param int<1, max> $page
     */
    private function page(FakeVenues $fakeVenues, int $page, OpeningFilter $openingFilter): VenueListPage
    {
        return new ListVenuePageService(
            cachedTexts: $this->fakeCachedTexts,
            venues: $fakeVenues,
            clock: new FakeClock(Instants::utc('2026-01-09 14:30:15')),
        )->get(
            townId: 1,
            page: $page,
            pageSize: 2,
            types: ImmutableList::empty(),
            openingFilter: $openingFilter,
            venueOrderBy: VenueOrderBy::Smart,
        );
    }

    /**
     * One of them is open on Friday, when these tests look.
     */
    private function threeVenues(): FakeVenues
    {
        return new FakeVenues(ImmutableList::fromArray([
            StoredVenue::numbered(1),
            StoredVenue::numbered(2)->withImages(['2.jpg'])->openOn(
                day: 5,
                opens: '09:00',
                closes: '17:00',
            ),
            StoredVenue::numbered(3),
        ]));
    }
}
