<?php

declare(strict_types=1);

namespace Tests\Unit\Venues;

use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Venues\ListQuery;
use IanFlanagan\PhpHttpServer\RequestFields;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ListQueryTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function queriesForTheDefaults(): Iterator
    {
        yield 'nothing' => [''];
        yield 'nothing in each' => ['page=&types=&order_by='];
        yield 'what makes no sense' => ['page=one&types=pub&order_by=name'];
        yield 'what is out of range' => ['page=0&order_by=9'];
        yield 'a page before the first' => ['page=-1'];
    }

    public function test_a_list_is_asked_for_by_its_page_its_filters_and_its_order(): void
    {
        $listQuery = ListQuery::in(RequestFields::fromUrlEncoded('page=3&types=Cafe,restaurant&open_now=&order_by=2'));

        $this->assertSame(3, $listQuery->page);
        $this->assertSame(
            [VenueType::Cafe, VenueType::Restaurant],
            $listQuery->venueFilters->types->items,
        );
        $this->assertSame(OpeningFilter::OpenNow, $listQuery->venueFilters->openingFilter);
        $this->assertSame(VenueOrderBy::NearTo, $listQuery->venueOrderBy);
    }

    #[DataProvider('queriesForTheDefaults')]
    public function test_it_is_the_first_page_of_every_venue_unless_asked_otherwise(string $query): void
    {
        $listQuery = ListQuery::in(RequestFields::fromUrlEncoded($query));

        $this->assertSame(1, $listQuery->page);
        $this->assertSame([], $listQuery->venueFilters->types->items);
        $this->assertSame(OpeningFilter::AnyTime, $listQuery->venueFilters->openingFilter);
        $this->assertSame(VenueOrderBy::Smart, $listQuery->venueOrderBy);
    }

    public function test_open_now_asks_for_open_venues_whatever_its_value(): void
    {
        $this->assertSame(
            OpeningFilter::OpenNow,
            ListQuery::in(RequestFields::fromUrlEncoded('open_now=0'))->venueFilters->openingFilter,
        );
    }
}
