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
}
