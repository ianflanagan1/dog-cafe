<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Models\Town;
use App\Views\MapPage;
use PHPUnit\Framework\TestCase;

final class MapPageTest extends TestCase
{
    public function test_the_map_starts_centred_on_the_town(): void
    {
        $body = $this->page(cafe: true, restaurant: true, bar: true, openNow: false)->body()->markup;

        $this->assertStringContainsString('id="latSetter" value="51.25"', $body);
        $this->assertStringContainsString('id="lngSetter" value="-2.5"', $body);
        $this->assertStringContainsString('id="zoomSetter" value="13"', $body);
    }

    public function test_only_the_chosen_filters_are_ticked(): void
    {
        $cafeAndOpen = $this->page(cafe: true, restaurant: false, bar: false, openNow: true)->body()->markup;
        $restaurantAndBar = $this->page(cafe: false, restaurant: true, bar: true, openNow: false)->body()->markup;

        $this->assertSame(['typesCafes', 'open_now'], $this->ticked($cafeAndOpen));
        $this->assertSame(['typesRestaurants', 'typesBars'], $this->ticked($restaurantAndBar));
    }

    public function test_the_page_is_titled(): void
    {
        $head = $this->page(cafe: true, restaurant: true, bar: true, openNow: false)->head()->markup;

        $this->assertSame("    <title>Map</title>\n    <link rel=\"canonical\" href=\"/map\" />", $head);
    }

    private function page(bool $cafe, bool $restaurant, bool $bar, bool $openNow): MapPage
    {
        return new MapPage(new Town(id: 1, name: 'Bath', nameUrl: 'Bath', nameUrlLower: 'bath', nameSearch: 'bath', county: 'Somerset', venueCount: 1, lat: 51.25, lng: -2.5), $cafe, $restaurant, $bar, $openNow);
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
