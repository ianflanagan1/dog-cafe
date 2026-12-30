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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\StoredVenue;

final class VenuePageTest extends TestCase
{
    /**
     * @return iterable<string, array{int<1, 7>, int<0, 3>}>
     */
    public static function imageCounts(): iterable
    {
        yield '1 image' => [1, 0];
        yield '4 images' => [4, 0];
        yield '5 images' => [5, 1];
        yield '6 images' => [6, 2];
        yield '7 images' => [7, 3];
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
     * @param int<0, 3> $doubleColumns
     */
    #[DataProvider('imageCounts')]
    public function test_every_image_is_shown_in_order_in_at_most_four_columns(int $count, int $doubleColumns): void
    {
        $images = ImmutableList::generate($count, static fn (int $position): string => $position + 1 . '.jpg');

        $body = $this->page(['images' => $images])->body()->markup;

        preg_match_all(
            pattern: '#/images/mid/([^"]+)#',
            subject: $body,
            matches: $matches,
            flags: PREG_PATTERN_ORDER,
        );
        $this->assertSame($images->items, $matches[1]);
        $this->assertSame(
            $doubleColumns,
            substr_count($body, '<div class="double">'),
        );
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
