<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Towns\Town;
use App\Views\MapPage;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class MapPageTest extends TestCase
{
    public function test_the_map_starts_centred_on_the_town(): void
    {
        $body = $this->page(
            types: [VenueType::Cafe, VenueType::Restaurant, VenueType::Bar],
            openingFilter: OpeningFilter::AnyTime,
        )->body()->markup;

        $this->assertStringContainsString('id="latSetter" value="51.25"', $body);
        $this->assertStringContainsString('id="lngSetter" value="-2.5"', $body);
        $this->assertStringContainsString('id="zoomSetter" value="13"', $body);
    }

    public function test_only_the_chosen_filters_are_ticked(): void
    {
        $cafeAndOpen = $this->page([VenueType::Cafe], OpeningFilter::OpenNow)->body()->markup;
        $restaurantAndBar = $this->page(
            types: [VenueType::Restaurant, VenueType::Bar],
            openingFilter: OpeningFilter::AnyTime,
        )->body()->markup;

        $this->assertSame(
            ['typesCafes', 'open_now'],
            $this->ticked($cafeAndOpen),
        );
        $this->assertSame(
            ['typesRestaurants', 'typesBars'],
            $this->ticked($restaurantAndBar),
        );
    }

    public function test_the_page_is_titled(): void
    {
        $head = $this->page(
            types: [VenueType::Cafe, VenueType::Restaurant, VenueType::Bar],
            openingFilter: OpeningFilter::AnyTime,
        )->head()->markup;

        $this->assertSame("    <title>Map</title>\n    <link rel=\"canonical\" href=\"/map\" />", $head);
    }

    /**
     * @param list<VenueType> $types
     */
    private function page(array $types, OpeningFilter $openingFilter): MapPage
    {
        return new MapPage(
            town: Town::of(
                id: 1,
                name: 'Bath',
                nameUrl: 'Bath',
                nameUrlLower: 'bath',
                nameSearch: 'bath',
                county: 'Somerset',
                venueCount: 1,
                lat: 51.25,
                lng: -2.5,
            ),
            types: ImmutableList::fromArray($types),
            openingFilter: $openingFilter,
        );
    }

    /**
     * @return list<string>
     */
    private function ticked(string $markup): array
    {
        preg_match_all(
            pattern: '/name="(\w+)" checked \/>/',
            subject: $markup,
            matches: $matches,
            flags: PREG_PATTERN_ORDER,
        );

        return $matches[1];
    }
}
