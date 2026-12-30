<?php

declare(strict_types=1);

namespace Tests\Unit\Http\DTOs;

use App\Enums\OpeningFilter;
use App\Http\DTOs\ListPageUrls;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class ListPageUrlsTest extends TestCase
{
    public function test_a_page_between_others_has_the_addresses_of_both(): void
    {
        $listPageUrls = $this->urls(page: 3, totalPages: 5);

        $this->assertSame('/list/Bath?page=3', $listPageUrls?->canonical->address);
        $this->assertSame('/list/Bath?page=2', $listPageUrls->prevPageUrl?->address);
        $this->assertSame('/list/Bath?page=4', $listPageUrls->nextPageUrl?->address);
    }

    public function test_an_only_page_has_no_neighbours(): void
    {
        $listPageUrls = $this->urls(page: 1, totalPages: 1);

        $this->assertSame('/list/Bath', $listPageUrls?->canonical->address);
        $this->assertNull($listPageUrls->prevPageUrl);
        $this->assertNull($listPageUrls->nextPageUrl);
    }

    public function test_a_page_after_the_last_has_no_addresses(): void
    {
        $this->assertNull($this->urls(page: 6, totalPages: 5));
    }

    /**
     * @param int<1, max> $page
     * @param int<0, max> $totalPages
     */
    private function urls(int $page, int $totalPages): ?ListPageUrls
    {
        return ListPageUrls::from(
            base: '/list',
            totalPages: $totalPages,
            page: $page,
            types: ImmutableList::empty(),
            openingFilter: OpeningFilter::AnyTime,
            townNameUrl: 'Bath',
        );
    }
}
