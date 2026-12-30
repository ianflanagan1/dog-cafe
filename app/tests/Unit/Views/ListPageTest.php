<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Http\DTOs\ListPageUrls;
use App\Towns\Town;
use App\Views\ListPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class ListPageTest extends TestCase
{
    public function test_the_town_is_named_in_the_title_and_the_heading(): void
    {
        $listPage = $this->page(
            types: [VenueType::Cafe, VenueType::Restaurant, VenueType::Bar],
            openingFilter: OpeningFilter::AnyTime,
        );

        $this->assertStringContainsString(
            '<title>Bath &amp; Wells&#039;s Dog-Friendly Cafes!</title>',
            $listPage->head()->markup,
        );
        $this->assertStringContainsString(
            '<div>Dog-friendly places in Bath &amp; Wells</div>',
            $listPage->body()->markup,
        );
    }

    public function test_the_script_is_told_the_town_and_the_page_it_starts_from(): void
    {
        $body = $this->page(
            types: [VenueType::Cafe, VenueType::Restaurant, VenueType::Bar],
            openingFilter: OpeningFilter::AnyTime,
        )->body()->markup;

        $this->assertStringContainsString('id="cityUrlSetter" value="Bath_Wells"', $body);
        $this->assertStringContainsString('id="currPageSetter" value="2"', $body);
        $this->assertStringContainsString('id="totalPagesSetter" value="3"', $body);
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

    public function test_the_canonical_page_keeps_the_page_number(): void
    {
        $this->assertStringContainsString(
            '<link rel="canonical" href="/list/Bath_Wells?page=2" />',
            $this->page(
                types: [VenueType::Cafe, VenueType::Restaurant, VenueType::Bar],
                openingFilter: OpeningFilter::AnyTime,
            )->head()->markup,
        );
    }

    public function test_a_town_can_be_searched_for(): void
    {
        $this->assertTrue($this->page(types: [], openingFilter: OpeningFilter::AnyTime)->hasSearch());
    }

    /**
     * @param list<VenueType> $types
     */
    private function page(array $types, OpeningFilter $openingFilter): ListPage
    {
        return new ListPage(
            town: Town::of(
                id: 1,
                name: 'Bath & Wells',
                nameUrl: 'Bath_Wells',
                nameUrlLower: 'bath_wells',
                nameSearch: 'bath wells',
                county: 'Somerset',
                venueCount: 1,
                lat: 51.25,
                lng: -2.5,
            ),
            page: 2,
            totalPages: 3,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/list/Bath_Wells?page=2'),
                prevPageUrl: null,
                nextPageUrl: null,
            ),
            venues: ImmutableList::empty(),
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
