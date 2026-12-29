<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Http\DTOs\ListPageUrls;
use App\Views\VenueList;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use PHPUnit\Framework\TestCase;

final class VenueListTest extends TestCase
{
    private const array VENUE = [
        'name'        => 'Dog & Duck',
        'ext_id'      => 'abc',
        'types'       => [['value' => 1, 'name' => 'Cafe', 'css_class' => 'cafe']],
        'image'       => 'dog.jpg',
        'open'        => true,
        'change_time' => '17:00',
    ];

    public function test_a_venue_links_to_its_page_with_its_name_types_and_picture(): void
    {
        $markup = VenueList::html(
            page: 1,
            listPageUrls: new ListPageUrls(
                canonical: SafeUrl::fromLiteral('/list'),
                prevPageUrl: null,
                nextPageUrl: null,
            ),
            venues: [self::VENUE],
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
            venues: [[...self::VENUE, 'image' => null]],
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
            venues: [
                self::VENUE,
                [...self::VENUE, 'open' => false, 'change_time' => '09:00'],
            ],
        )->markup;

        $this->assertStringContainsString('<span class="open">Open</span> till 17:00', $markup);
        $this->assertStringContainsString('<span class="closed">Opens 09:00</span>', $markup);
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
            venues: [],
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
                venues: [],
            )->markup,
        );
        $this->assertStringNotContainsString(
            'Previous page',
            VenueList::html(
                page: 1,
                listPageUrls: $first,
                venues: [],
            )->markup,
        );
        $this->assertStringContainsString(
            '<a href="/list">Previous page</a>',
            VenueList::html(
                page: 2,
                listPageUrls: $last,
                venues: [],
            )->markup,
        );
        $this->assertStringNotContainsString(
            'Next page',
            VenueList::html(
                page: 2,
                listPageUrls: $last,
                venues: [],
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
                venues: [],
            )->markup,
        );
        $this->assertStringContainsString(
            '<div class="page-title">Page 2</div>',
            VenueList::html(
                page: 2,
                listPageUrls: $listPageUrls,
                venues: [],
            )->markup,
        );
    }
}
