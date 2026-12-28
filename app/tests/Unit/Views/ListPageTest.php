<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Http\DTOs\ListPageUrls;
use App\Models\Town;
use App\Views\ListPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use PHPUnit\Framework\TestCase;

final class ListPageTest extends TestCase
{
    public function test_the_town_is_named_in_the_title_and_the_heading(): void
    {
        $listPage = $this->page(cafe: true, restaurant: true, bar: true, openNow: false);

        $this->assertStringContainsString('<title>Bath &amp; Wells&#039;s Dog-Friendly Cafes!</title>', $listPage->head()->markup);
        $this->assertStringContainsString('<div>Dog-friendly places in Bath &amp; Wells</div>', $listPage->body()->markup);
    }

    public function test_the_script_is_told_the_town_and_the_page_it_starts_from(): void
    {
        $body = $this->page(cafe: true, restaurant: true, bar: true, openNow: false)->body()->markup;

        $this->assertStringContainsString('id="cityUrlSetter" value="Bath_Wells"', $body);
        $this->assertStringContainsString('id="currPageSetter" value="2"', $body);
        $this->assertStringContainsString('id="totalPagesSetter" value="3"', $body);
    }

    public function test_only_the_chosen_filters_are_ticked(): void
    {
        $cafeAndOpen = $this->page(cafe: true, restaurant: false, bar: false, openNow: true)->body()->markup;
        $restaurantAndBar = $this->page(cafe: false, restaurant: true, bar: true, openNow: false)->body()->markup;

        $this->assertSame(['typesCafes', 'open_now'], $this->ticked($cafeAndOpen));
        $this->assertSame(['typesRestaurants', 'typesBars'], $this->ticked($restaurantAndBar));
    }

    public function test_the_canonical_page_keeps_the_page_number(): void
    {
        $this->assertSame('/list/Bath_Wells?page=2', $this->page(cafe: true, restaurant: true, bar: true, openNow: false)->canonical()->address);
    }

    private function page(bool $cafe, bool $restaurant, bool $bar, bool $openNow): ListPage
    {
        return new ListPage(
            new Town(1, 'Bath & Wells', 'Bath_Wells', 'bath_wells', 'bath wells', 'Somerset', 1, 51.25, -2.5),
            2,
            3,
            new ListPageUrls(SafeUrl::fromLiteral('/list/Bath_Wells?page=2'), prevPageUrl: null, nextPageUrl: null),
            [],
            $cafe,
            $restaurant,
            $bar,
            $openNow,
        );
    }

    /**
     * @return list<string>
     */
    private function ticked(string $markup): array
    {
        preg_match_all('/name="(\w+)" checked \/>/', $markup, $matches);

        return $matches[1];
    }
}
