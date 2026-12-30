<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Http\DTOs\ListPageUrls;
use App\Views\FavouritesPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class FavouritesPageTest extends TestCase
{
    public function test_the_script_is_told_the_page_it_starts_from(): void
    {
        $body = new FavouritesPage(
            page: 2,
            totalPages: 3,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/favs?page=2'),
                prevPageUrl: null,
                nextPageUrl: null,
            ),
            venues: ImmutableList::empty(),
        )->body()->markup;

        $this->assertStringContainsString('id="currPageSetter" value="2"', $body);
        $this->assertStringContainsString('id="totalPagesSetter" value="3"', $body);
        $this->assertStringContainsString('No results', $body);
    }

    public function test_the_head_links_the_pages_either_side(): void
    {
        $head = new FavouritesPage(
            page: 2,
            totalPages: 3,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/favs?page=2'),
                prevPageUrl: SafeUrl::fromLiteral('/favs'),
                nextPageUrl: SafeUrl::fromLiteral('/favs?page=3'),
            ),
            venues: ImmutableList::empty(),
        )->head()->markup;

        $this->assertStringContainsString('<title>Favourites</title>', $head);
        $this->assertStringContainsString('<link rel="prev" href="/favs"/>', $head);
        $this->assertStringContainsString('<link rel="next" href="/favs?page=3"/>', $head);
    }

    public function test_there_is_no_search(): void
    {
        $this->assertFalse(new FavouritesPage(
            page: 1,
            totalPages: 1,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/favs'),
                prevPageUrl: null,
                nextPageUrl: null,
            ),
            venues: ImmutableList::empty(),
        )->hasSearch());
    }
}
