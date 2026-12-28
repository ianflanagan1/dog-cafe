<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\VenueType;
use App\Services\VenueRouteBuilderService;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VenueRouteBuilderServiceTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{page: positive-int, types: list<VenueType>, openNow: bool, expected: non-empty-string}>
     */
    public static function cases_to_test_query_string(): Iterator
    {
        yield 'No types' => [
            'page' => 1,
            'types' => [],
            'openNow' => false,
            'expected' => '/list/London',
        ];
        yield 'One type' => [
            'page' => 1,
            'types' => [VenueType::Cafe],
            'openNow' => false,
            'expected' => '/list/London?types=cafe',
        ];
        yield 'Several types' => [
            'page' => 1,
            'types' => [VenueType::Cafe, VenueType::Bar],
            'openNow' => false,
            'expected' => '/list/London?types=cafe,bar',
        ];
        yield 'No types, with page and open_now' => [
            'page' => 2,
            'types' => [],
            'openNow' => true,
            'expected' => '/list/London?page=2&open_now=',
        ];
        yield 'One type, with page and open_now' => [
            'page' => 2,
            'types' => [VenueType::Cafe],
            'openNow' => true,
            'expected' => '/list/London?page=2&types=cafe&open_now=',
        ];
        yield 'Several types, with page and open_now' => [
            'page' => 2,
            'types' => [VenueType::Cafe, VenueType::Bar],
            'openNow' => true,
            'expected' => '/list/London?page=2&types=cafe,bar&open_now=',
        ];
    }

    /**
     * @param positive-int $page
     * @param list<VenueType> $types
     * @param non-empty-string $expected
     */
    #[DataProvider('cases_to_test_query_string')]
    public function test_types_are_written_as_one_comma_separated_value(int $page, array $types, bool $openNow, string $expected): void
    {
        $url = VenueRouteBuilderService::build(base: '/list', totalPages: 3, page: $page, types: $types, openNow: $openNow, town: 'London');

        $this->assertSame($expected, $url);
    }
}
