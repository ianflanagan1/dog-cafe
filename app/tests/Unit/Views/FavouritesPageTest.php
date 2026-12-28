<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Http\DTOs\ListPageUrls;
use App\Views\FavouritesPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use PHPUnit\Framework\TestCase;

final class FavouritesPageTest extends TestCase
{
    public function test_the_script_is_told_the_page_it_starts_from(): void
    {
        $body = new FavouritesPage(2, 3, new ListPageUrls(SafeUrl::fromLiteral('/favs?page=2'), prevPageUrl: null, nextPageUrl: null), [])->body()->markup;

        $this->assertStringContainsString('id="currPageSetter" value="2"', $body);
        $this->assertStringContainsString('id="totalPagesSetter" value="3"', $body);
        $this->assertStringContainsString('No results', $body);
    }

    public function test_the_head_links_the_pages_either_side(): void
    {
        $head = new FavouritesPage(2, 3, new ListPageUrls(SafeUrl::fromLiteral('/favs?page=2'), SafeUrl::fromLiteral('/favs'), SafeUrl::fromLiteral('/favs?page=3')), [])->head()->markup;

        $this->assertStringContainsString('<title>Favourites</title>', $head);
        $this->assertStringContainsString('<link rel="prev" href="/favs"/>', $head);
        $this->assertStringContainsString('<link rel="next" href="/favs?page=3"/>', $head);
    }
}
