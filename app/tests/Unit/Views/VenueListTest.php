<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Enums\Locality;
use App\Enums\VenueType;
use App\Http\DTOs\ListPageUrls;
use App\OpeningHours\LocalTime;
use App\OpeningHours\OpenBetween;
use App\OpeningHours\OpeningHours;
use App\Venues\ListedVenue;
use App\Venues\NotRecorded;
use App\Venues\VenueSummary;
use App\Views\VenueList;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Instants;
use Tests\Fixtures\StoredVenue;

final class VenueListTest extends TestCase
{
    public function test_a_venue_links_to_its_page_with_its_name_types_and_picture(): void
    {
        $markup = VenueList::html(
            page: 1,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/list'),
                prevPageUrl: null,
                nextPageUrl: null,
            ),
            venues: ImmutableList::fromArray([self::openTill5('dog.jpg')]),
        )->markup;

        $this->assertStringContainsString('<a class="venue" href="/venue/abc">', $markup);
        $this->assertStringContainsString('<div>Dog &amp; Duck</div>', $markup);
        $this->assertStringContainsString('<div class="cafe">Cafe</div>', $markup);
        $this->assertStringContainsString('<img src="/images/small/dog.jpg" loading="lazy" />', $markup);
    }

    public function test_a_venue_without_a_picture_gets_the_placeholder(): void
    {
        $markup = VenueList::html(
            page: 1,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/list'),
                prevPageUrl: null,
                nextPageUrl: null,
            ),
            venues: ImmutableList::fromArray([self::openTill5(NotRecorded::ForVenue)]),
        )->markup;

        $this->assertStringContainsString('<img src="/images/core/no-image.svg" />', $markup);
    }

    public function test_an_open_venue_shows_when_it_closes_and_a_closed_one_when_it_opens(): void
    {
        $markup = VenueList::html(
            page: 1,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/list'),
                prevPageUrl: null,
                nextPageUrl: null,
            ),
            venues: ImmutableList::fromArray([
                self::openTill5('dog.jpg'),
                self::listed(StoredVenue::numbered(1)->openOn(
                    day: 5,
                    opens: '15:00',
                    closes: '17:00',
                )->summary()),
            ]),
        )->markup;

        $this->assertStringContainsString('<span class="open">Open</span> till 5:00 pm', $markup);
        $this->assertStringContainsString('<span class="closed">Opens at 3:00 pm</span>', $markup);
    }

    public function test_an_empty_list_says_so(): void
    {
        $markup = VenueList::html(
            page: 1,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/list'),
                prevPageUrl: null,
                nextPageUrl: null,
            ),
            venues: ImmutableList::empty(),
        )->markup;

        $this->assertStringContainsString('<div id="paginateNoResults">No results</div>', $markup);
    }

    public function test_only_the_pages_that_exist_are_linked(): void
    {
        $first = new ListPageUrls(
            canonical: SafeUrl::fromLiteral('/list'),
            prevPageUrl: null,
            nextPageUrl: SafeUrl::fromLiteral('/list?a=1&page=2'),
        );
        $last = new ListPageUrls(
            canonical: SafeUrl::fromLiteral('/list?page=2'),
            prevPageUrl: SafeUrl::fromLiteral('/list'),
            nextPageUrl: null,
        );

        $this->assertStringContainsString(
            '<a href="/list?a=1&amp;page=2">Next page</a>',
            VenueList::html(
                page: 1,
                listPageUrls: $first,
                venues: ImmutableList::empty(),
            )->markup,
        );
        $this->assertStringNotContainsString(
            'Previous page',
            VenueList::html(
                page: 1,
                listPageUrls: $first,
                venues: ImmutableList::empty(),
            )->markup,
        );
        $this->assertStringContainsString(
            '<a href="/list">Previous page</a>',
            VenueList::html(
                page: 2,
                listPageUrls: $last,
                venues: ImmutableList::empty(),
            )->markup,
        );
        $this->assertStringNotContainsString(
            'Next page',
            VenueList::html(
                page: 2,
                listPageUrls: $last,
                venues: ImmutableList::empty(),
            )->markup,
        );
        $this->assertStringNotContainsString('rel="prev"', VenueList::headLinks($first)->markup);
        $this->assertStringNotContainsString('rel="next"', VenueList::headLinks($last)->markup);
    }

    public function test_only_later_pages_are_numbered(): void
    {
        $listPageUrls = new ListPageUrls(
            canonical: SafeUrl::fromLiteral('/list'),
            prevPageUrl: null,
            nextPageUrl: null,
        );

        $this->assertStringNotContainsString(
            'page-title',
            VenueList::html(
                page: 1,
                listPageUrls: $listPageUrls,
                venues: ImmutableList::empty(),
            )->markup,
        );
        $this->assertStringContainsString(
            '<div class="page-title">Page 2</div>',
            VenueList::html(
                page: 2,
                listPageUrls: $listPageUrls,
                venues: ImmutableList::empty(),
            )->markup,
        );
    }

    public function test_a_page_between_others_is_laid_out_with_a_link_to_each(): void
    {
        $listPageUrls = new ListPageUrls(
            canonical: SafeUrl::fromLiteral('/list?page=2'),
            prevPageUrl: SafeUrl::fromLiteral('/list'),
            nextPageUrl: SafeUrl::fromLiteral('/list?page=3'),
        );

        $this->assertSame(
            "  <link rel=\"prev\" href=\"/list\"/>\n  <link rel=\"next\" href=\"/list?page=3\"/>\n    <link rel=\"canonical\" href=\"/list?page=2\" />",
            VenueList::headLinks($listPageUrls)->markup,
        );
        $this->assertSame(
            <<<'HTML'
                    <div id="pageHolder">
                      <div class="page" data-page="2">
                        <div class="page-title">Page 2</div>        <noscript><a href="/list">Previous page</a></noscript>
                        <a class="venue" href="/venue/abc">
                HTML . " \n" . <<<'HTML'
                    <img src="/images/small/dog.jpg" loading="lazy" />
                    <div class="body">
                        <div>Dog &amp; Duck</div>
                        <div class="types-holder">
                    <div class="cafe">Cafe</div>
                </div>
                        <div><span class="open">Open</span> till 5:00 pm</div>
                    </div>
                </a>
                        <noscript><a href="/list?page=3">Next page</a></noscript>
                      </div>
                    </div>
                HTML,
            VenueList::html(
                page: 2,
                listPageUrls: $listPageUrls,
                venues: ImmutableList::fromArray([self::openTill5('dog.jpg')]),
            )->markup,
        );
    }

    /**
     * @param non-empty-string|NotRecorded $image
     */
    private static function openTill5(string|NotRecorded $image): ListedVenue
    {
        return self::listed(VenueSummary::of(
            extId: 'abc',
            name: 'Dog & Duck',
            image: $image,
            types: ImmutableList::fromArray([VenueType::Cafe]),
            openingHours: OpeningHours::of([5 => OpenBetween::of('09:00', '17:00')]),
        ));
    }

    /**
     * The venue as it is listed on a Friday at 14:30.
     */
    private static function listed(VenueSummary $venueSummary): ListedVenue
    {
        return ListedVenue::at(
            venueSummary: $venueSummary,
            localTime: LocalTime::at(Instants::utc('2026-01-09 14:30:00'), Locality::UnitedKingdom),
        );
    }
}
