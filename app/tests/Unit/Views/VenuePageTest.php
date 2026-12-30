<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Enums\VenueType;
use App\Favourites\FavouriteState;
use App\Framework\Session\LoginState;
use App\OpeningHours\OpenBetween;
use App\OpeningHours\OpeningHours;
use App\Venues\NotRecorded;
use App\Venues\VenueDetails;
use App\Views\VenuePage;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\StoredVenue;

final class VenuePageTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{int<1, 7>, list<non-empty-string>}>
     */
    public static function imageCounts(): Iterator
    {
        yield '1 image' => [1, ['1']];
        yield '2 images' => [2, ['1', '2']];
        yield '3 images' => [3, ['1', '2', '3']];
        yield '4 images' => [4, ['1', '2', '3', '4']];
        yield '5 images' => [5, ['1', '2', '3', '4 5']];
        yield '6 images' => [6, ['1', '2', '3 4', '5 6']];
        yield '7 images' => [7, ['1', '2 3', '4 5', '6 7']];
    }

    /**
     * @return iterable<string, array{non-empty-string}>
     */
    public static function unsafeWebsites(): iterable
    {
        yield 'script' => ['javascript:alert(1)'];
        yield 'script naming a web address' => ['javascript:alert(1)//https://dog.example'];
        yield 'script on a line above a web address' => ["javascript:alert(1)\nhttps://dog.example"];
        yield 'data' => ['data:text/html,<script>alert(1)</script>'];
        yield 'no scheme' => ['dog.example'];
    }

    public function test_the_venue_is_described(): void
    {
        $venuePage = $this->page(['street' => '1 High St', 'area' => 'Oldfield', 'publicPhone' => '01225']);
        $body = $venuePage->body()->markup;

        $this->assertStringContainsString('<title>Dog &amp; Duck - Dog Cafe</title>', $venuePage->head()->markup);
        $this->assertStringContainsString('<link rel="canonical" href="/venue/dog-duck" />', $venuePage->head()->markup);
        $this->assertStringContainsString('<div>Dog &amp; Duck</div>', $body);
        $this->assertStringContainsString('<div class="cafe">Cafe</div>', $body);
        $this->assertStringContainsString('<div id="street">1 High St</div>', $body);
        $this->assertStringContainsString('<span>Oldfield</span>', $body);
        $this->assertStringContainsString('<span>Bath</span>', $body);
        $this->assertStringContainsString('<div id="phone">01225</div>', $body);
    }

    public function test_every_day_has_its_opening_times(): void
    {
        $body = $this->page(['openingHours' => OpeningHours::of([1 => OpenBetween::of('09:00', '17:30')])])->body()->markup;

        $this->assertMatchesRegularExpression('#<td>Monday</td>\s*<td>9:00 am - 5:30 pm</td>#', $body);
        $this->assertSame(
            6,
            substr_count($body, '<td>closed</td>'),
        );
    }

    public function test_a_visitor_is_asked_to_log_in_to_save_a_favourite(): void
    {
        $body = $this->page([])->body()->markup;

        $this->assertStringContainsString(
            '<a href="/login?location=%2Fvenue%2Fdog-duck"><img src="/images/core/fav-off.svg" /></a>',
            $body,
        );
        $this->assertStringNotContainsString('id="favButton"', $body);
    }

    public function test_a_user_sees_whether_the_venue_is_a_favourite(): void
    {
        $this->assertStringContainsString(
            '<div id="favButton"><img src="/images/core/fav-on.svg" /></div>',
            $this->pageForUser(FavouriteState::Saved)->body()->markup,
        );
        $this->assertStringContainsString(
            '<div id="favButton"><img src="/images/core/fav-off.svg" /></div>',
            $this->pageForUser(FavouriteState::NotSaved)->body()->markup,
        );
    }

    /**
     * @param int<1, 7> $count
     * @param list<non-empty-string> $columns
     */
    #[DataProvider('imageCounts')]
    public function test_every_image_is_shown_in_order_in_at_most_four_columns(int $count, array $columns): void
    {
        preg_match_all(
            pattern: '#<div(?: class="double")?>((?:\s+<img src="/images/mid/\d\.jpg" loading="lazy" />)+)\s+</div>#',
            subject: $this->page(['images' => self::images($count)])->body()->markup,
            matches: $matches,
            flags: PREG_PATTERN_ORDER,
        );

        $this->assertSame(
            $columns,
            ImmutableList::fromArray($matches[1])->map(
                static fn (string $images): string => trim((string) preg_replace(
                    pattern: '/\D+/',
                    replacement: ' ',
                    subject: $images,
                )),
            )->items,
        );
    }

    public function test_a_column_of_two_images_is_marked_as_double(): void
    {
        $this->assertStringContainsString(
            <<<'HTML'
                <div id="images"><div>
                                        <img src="/images/mid/1.jpg" loading="lazy" />
                                    </div>
                                    <div>
                                        <img src="/images/mid/2.jpg" loading="lazy" />
                                    </div>
                                    <div>
                                        <img src="/images/mid/3.jpg" loading="lazy" />
                                    </div>
                                    <div class="double">
                                        <img src="/images/mid/4.jpg" loading="lazy" />
                                        <img src="/images/mid/5.jpg" loading="lazy" />
                                    </div>
                                    </div>
                HTML,
            $this->page(['images' => self::images(5)])->body()->markup,
        );
    }

    public function test_an_only_image_is_followed_by_no_gap(): void
    {
        $this->assertStringContainsString(
            <<<'HTML'
                <div id="images"><div>
                                        <img src="/images/mid/1.jpg" loading="lazy" />
                                    </div></div>
                HTML,
            $this->page(['images' => self::images(1)])->body()->markup,
        );
    }

    public function test_the_script_is_told_where_the_venue_is_and_whether_it_is_a_favourite(): void
    {
        $this->assertStringStartsWith(
            <<<'HTML'
                <input type="hidden" id="latSetter" value="51.5" />
                <input type="hidden" id="lngSetter" value="-0.1391598" />
                <input type="hidden" id="favSetter" value="1" />
                <input type="hidden" id="extIdSetter" value="0000000000000000000001" />
                HTML,
            $this->pageForUser(FavouriteState::Saved)->body()->markup,
        );
        $this->assertStringContainsString(
            '<input type="hidden" id="favSetter" value="0" />',
            $this->pageForUser(FavouriteState::NotSaved)->body()->markup,
        );
    }

    public function test_a_town_can_be_searched_for(): void
    {
        $this->assertTrue($this->page([])->hasSearch());
    }

    public function test_a_venue_without_images_has_no_gallery(): void
    {
        $this->assertStringNotContainsString('id="images"', $this->page([])->body()->markup);
    }

    public function test_a_website_is_linked(): void
    {
        $body = $this->page(['website' => 'https://dog.example/?a=1&b=2'])->body()->markup;

        $this->assertStringContainsString('<a href="https://dog.example/?a=1&amp;b=2">Website</a>', $body);
    }

    /**
     * @param non-empty-string $website
     */
    #[DataProvider('unsafeWebsites')]
    public function test_a_website_that_is_not_a_web_address_is_not_linked(string $website): void
    {
        $this->assertStringNotContainsString('Website', $this->page(['website' => $website])->body()->markup);
    }

    public function test_a_web_addresss_scheme_may_be_in_capitals(): void
    {
        $body = $this->page(['website' => 'HTTP://dog.example'])->body()->markup;

        $this->assertStringContainsString('<a href="HTTP://dog.example">Website</a>', $body);
    }

    public function test_a_venue_without_a_website_has_no_link(): void
    {
        $this->assertStringNotContainsString('Website', $this->page([])->body()->markup);
    }

    /**
     * @param int<1, 7> $count
     * @return ImmutableList<non-empty-string>
     */
    private static function images(int $count): ImmutableList
    {
        return ImmutableList::generate($count, static fn (int $position): string => $position + 1 . '.jpg');
    }

    /**
     * The page of a venue with these details, for a visitor.
     *
     * @param array{
     *      images?: ImmutableList<non-empty-string>,
     *      openingHours?: OpeningHours,
     *      street?: non-empty-string,
     *      area?: non-empty-string,
     *      publicPhone?: non-empty-string,
     *      website?: non-empty-string,
     * } $details
     */
    private function page(array $details): VenuePage
    {
        return new VenuePage(
            venue: VenueDetails::of(
                id: 1,
                extId: 'abc',
                name: 'Dog & Duck',
                humanUrl: 'dog-duck',
                town: 'Bath',
                lat: 51.25,
                lng: -2.5,
                images: $details['images'] ?? ImmutableList::empty(),
                types: ImmutableList::fromArray([VenueType::Cafe]),
                openingHours: $details['openingHours'] ?? OpeningHours::of([]),
                street: $details['street'] ?? NotRecorded::ForVenue,
                area: $details['area'] ?? NotRecorded::ForVenue,
                publicPhone: $details['publicPhone'] ?? NotRecorded::ForVenue,
                website: $details['website'] ?? NotRecorded::ForVenue,
            ),
            favouriteState: FavouriteState::NotSaved,
            loginState: LoginState::LoggedOut,
        );
    }

    private function pageForUser(FavouriteState $favouriteState): VenuePage
    {
        return new VenuePage(
            venue: StoredVenue::numbered(1)->details(),
            favouriteState: $favouriteState,
            loginState: LoginState::LoggedIn,
        );
    }
}
