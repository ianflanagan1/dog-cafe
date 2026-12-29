<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Framework\Session\LoginState;
use App\Models\Venue;
use App\Views\VenuePage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @phpstan-import-type VenueFull from Venue
 */
final class VenuePageTest extends TestCase
{
    private const array DAY = ['day' => 'Monday', 'time' => '09:00 - 17:00'];

    /** @var VenueFull */
    private const array VENUE = [
        'id'            => 1,
        'ext_id'        => 'abc',
        'name'          => 'Dog & Duck',
        'human_url'     => 'dog-duck',
        'town'          => 'Bath',
        'lat'           => 51.25,
        'lng'           => -2.5,
        'images'        => [],
        'is_cafe'       => true,
        'is_restaurant' => false,
        'is_bar'        => false,
        'fav'           => 0,
        'types'         => [['value' => 1, 'name' => 'Cafe', 'css_class' => 'cafe']],
        'openClose'     => [self::DAY, self::DAY, self::DAY, self::DAY, self::DAY, self::DAY, self::DAY],
        'open_0'        => null,
        'close_0'       => null,
        'open_1'        => null,
        'close_1'       => null,
        'open_2'        => null,
        'close_2'       => null,
        'open_3'        => null,
        'close_3'       => null,
        'open_4'        => null,
        'close_4'       => null,
        'open_5'        => null,
        'close_5'       => null,
        'open_6'        => null,
        'close_6'       => null,
        'street'        => null,
        'area'          => null,
        'locality'      => null,
        'region'        => null,
        'postcode'      => null,
        'public_phone'  => null,
        'website'       => null,
    ];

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
        $venuePage = new VenuePage(
            venue: [...self::VENUE, 'street' => '1 High St', 'area' => 'Oldfield', 'public_phone' => '01225'],
            loginState: LoginState::LoggedOut,
        );
        $body = $venuePage->body()->markup;

        $this->assertStringContainsString('<title>Dog &amp; Duck - Dog Cafe</title>', $venuePage->head()->markup);
        $this->assertStringContainsString('<link rel="canonical" href="/venue/dog-duck" />', $venuePage->head()->markup);
        $this->assertStringContainsString('<div>Dog &amp; Duck</div>', $body);
        $this->assertStringContainsString('<div class="cafe">Cafe</div>', $body);
        $this->assertStringContainsString('<div id="street">1 High St</div>', $body);
        $this->assertStringContainsString('<span>Oldfield</span>', $body);
        $this->assertStringContainsString('<span>Bath</span>', $body);
        $this->assertStringContainsString('<div id="phone">01225</div>', $body);
        $this->assertSame(
            7,
            substr_count($body, '<td>Monday</td>'),
        );
    }

    public function test_a_visitor_is_asked_to_log_in_to_save_a_favourite(): void
    {
        $body = new VenuePage(self::VENUE, LoginState::LoggedOut)->body()->markup;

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
            new VenuePage(
                venue: [...self::VENUE, 'fav' => 1],
                loginState: LoginState::LoggedIn,
            )->body()->markup,
        );
        $this->assertStringContainsString(
            '<div id="favButton"><img src="/images/core/fav-off.svg" /></div>',
            new VenuePage(self::VENUE, LoginState::LoggedIn)->body()->markup,
        );
    }

    /**
     * @param int<1, 7> $count
     * @param int<0, 3> $doubleColumns
     */
    #[DataProvider('imageCounts')]
    public function test_every_image_is_shown_in_order_in_at_most_four_columns(int $count, int $doubleColumns): void
    {
        $images = array_map(
            callback: static fn (int $number): string => $number . '.jpg',
            array: range(start: 1, end: $count),
        );

        $body = new VenuePage(
            venue: [...self::VENUE, 'images' => $images],
            loginState: LoginState::LoggedOut,
        )->body()->markup;

        preg_match_all(
            pattern: '#/images/mid/([^"]+)#',
            subject: $body,
            matches: $matches,
            flags: PREG_PATTERN_ORDER,
        );
        $this->assertSame($images, $matches[1]);
        $this->assertSame(
            $doubleColumns,
            substr_count($body, '<div class="double">'),
        );
    }

    public function test_a_venue_without_images_has_no_gallery(): void
    {
        $this->assertStringNotContainsString(
            'id="images"',
            new VenuePage(self::VENUE, LoginState::LoggedOut)->body()->markup,
        );
    }

    public function test_a_website_is_linked(): void
    {
        $body = new VenuePage(
            venue: [...self::VENUE, 'website' => 'https://dog.example/?a=1&b=2'],
            loginState: LoginState::LoggedOut,
        )->body()->markup;

        $this->assertStringContainsString('<a href="https://dog.example/?a=1&amp;b=2">Website</a>', $body);
    }

    /**
     * @param non-empty-string $website
     */
    #[DataProvider('unsafeWebsites')]
    public function test_a_website_that_is_not_a_web_address_is_not_linked(string $website): void
    {
        $this->assertStringNotContainsString(
            'Website',
            new VenuePage(
                venue: [...self::VENUE, 'website' => $website],
                loginState: LoginState::LoggedOut,
            )->body()->markup,
        );
    }

    public function test_a_web_addresss_scheme_may_be_in_capitals(): void
    {
        $body = new VenuePage(
            venue: [...self::VENUE, 'website' => 'HTTP://dog.example'],
            loginState: LoginState::LoggedOut,
        )->body()->markup;

        $this->assertStringContainsString('<a href="HTTP://dog.example">Website</a>', $body);
    }

    public function test_a_venue_without_a_website_has_no_link(): void
    {
        $this->assertStringNotContainsString(
            'Website',
            new VenuePage(self::VENUE, LoginState::LoggedOut)->body()->markup,
        );
    }
}
