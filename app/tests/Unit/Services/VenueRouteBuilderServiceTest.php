<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Services\VenueRouteBuilderService;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VenueRouteBuilderServiceTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{page: positive-int, types: list<VenueType>, openingFilter: OpeningFilter, expected: non-empty-string}>
     */
    public static function cases_to_test_query_string(): Iterator
    {
        yield 'No types' => [
            'page' => 1,
            'types' => [],
            'openingFilter' => OpeningFilter::AnyTime,
            'expected' => '/list/London',
        ];
        yield 'One type' => [
            'page' => 1,
            'types' => [VenueType::Cafe],
            'openingFilter' => OpeningFilter::AnyTime,
            'expected' => '/list/London?types=cafe',
        ];
        yield 'Several types' => [
            'page' => 1,
            'types' => [VenueType::Cafe, VenueType::Bar],
            'openingFilter' => OpeningFilter::AnyTime,
            'expected' => '/list/London?types=cafe,bar',
        ];
        yield 'No types, with page and open_now' => [
            'page' => 2,
            'types' => [],
            'openingFilter' => OpeningFilter::OpenNow,
            'expected' => '/list/London?page=2&open_now=',
        ];
        yield 'One type, with page and open_now' => [
            'page' => 2,
            'types' => [VenueType::Cafe],
            'openingFilter' => OpeningFilter::OpenNow,
            'expected' => '/list/London?page=2&types=cafe&open_now=',
        ];
        yield 'Several types, with page and open_now' => [
            'page' => 2,
            'types' => [VenueType::Cafe, VenueType::Bar],
            'openingFilter' => OpeningFilter::OpenNow,
            'expected' => '/list/London?page=2&types=cafe,bar&open_now=',
        ];
    }

    /**
     * @return Iterator<non-empty-string, array{int<0, max>, int<0, max>, ?non-empty-string}>
     */
    public static function pages(): Iterator
    {
        yield 'the first' => [1, 3, '/favs'];
        yield 'the last' => [3, 3, '/favs?page=3'];
        yield 'before the first' => [0, 3, null];
        yield 'after the last' => [4, 3, null];
        yield 'after the only one' => [2, 1, null];
        yield 'the first of no results' => [1, 0, '/favs'];
        yield 'after the first of no results' => [2, 0, null];
    }

    /**
     * @param positive-int $page
     * @param list<VenueType> $types
     * @param non-empty-string $expected
     */
    #[DataProvider('cases_to_test_query_string')]
    public function test_types_are_written_as_one_comma_separated_value(int $page, array $types, OpeningFilter $openingFilter, string $expected): void
    {
        $url = VenueRouteBuilderService::build(
            base: '/list',
            totalPages: 3,
            page: $page,
            types: ImmutableList::fromArray($types),
            openingFilter: $openingFilter,
            town: 'London',
        );

        $this->assertSame($expected, $url);
    }

    /**
     * @param int<0, max> $page
     * @param int<0, max> $totalPages
     * @param ?non-empty-string $expected
     */
    #[DataProvider('pages')]
    public function test_only_a_page_that_exists_has_an_address_and_the_first_exists_without_results(int $page, int $totalPages, ?string $expected): void
    {
        $this->assertSame(
            $expected,
            VenueRouteBuilderService::build(
                base: '/favs',
                totalPages: $totalPages,
                page: $page,
                types: ImmutableList::empty(),
                openingFilter: OpeningFilter::AnyTime,
                town: null,
            ),
        );
    }
}
