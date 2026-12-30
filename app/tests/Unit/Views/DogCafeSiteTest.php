<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Session\LoginState;
use App\Framework\View\Page;
use App\Towns\Town;
use App\Views\DogCafeSite;
use App\Views\ErrorPage;
use App\Views\MapPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class DogCafeSiteTest extends TestCase
{
    public function test_the_pages_head_and_body_are_inside_the_document(): void
    {
        $errorPage = new ErrorPage(404);
        $markup = $this->document(
            page: $errorPage,
            loginState: LoginState::LoggedOut,
            userPictureUrl: null,
        );

        $this->assertStringStartsWith('<!DOCTYPE html>', $markup);
        $this->assertStringContainsString($errorPage->head()->markup . "\n<script></script>", $markup);
        $this->assertStringEndsWith($errorPage->body()->markup . "\n  </body>\n</html>", $markup);
    }

    public function test_a_visitors_login_link_names_no_page_to_return_to(): void
    {
        $markup = $this->document(
            page: new ErrorPage(404),
            loginState: LoginState::LoggedOut,
            userPictureUrl: null,
        );

        $this->assertSame(
            2,
            substr_count($markup, '<a href="/login">Login</a>'),
        );
        $this->assertStringNotContainsString('/settings', $markup);
    }

    public function test_a_user_can_reach_their_account_under_their_picture(): void
    {
        $markup = $this->document(
            page: new ErrorPage(404),
            loginState: LoginState::LoggedIn,
            userPictureUrl: SafeUrl::fromLiteral('/media/user/a&b.jpg'),
        );

        $this->assertStringContainsString(
            '<a href="/settings"><img id="profile" src="/media/user/a&amp;b.jpg" />Account</a>',
            $markup,
        );
        $this->assertStringContainsString('<a href="/settings">Account</a>', $markup);
        $this->assertStringNotContainsString('/login', $markup);
    }

    public function test_a_user_without_a_picture_gets_the_default_one(): void
    {
        $markup = $this->document(
            page: new ErrorPage(404),
            loginState: LoginState::LoggedIn,
            userPictureUrl: null,
        );

        $this->assertStringContainsString('<img id="profile" src="/images/core/user.svg" />', $markup);
    }

    public function test_only_a_page_with_search_offers_the_town_search(): void
    {
        $town = Town::of(
            id: 1,
            name: 'Bath',
            nameUrl: 'Bath',
            nameUrlLower: 'bath',
            nameSearch: 'bath',
            county: 'Somerset',
            venueCount: 1,
            lat: 51.5,
            lng: -2.5,
        );
        $with = $this->document(
            page: new MapPage(
                town: $town,
                types: ImmutableList::fromArray([VenueType::Cafe, VenueType::Restaurant, VenueType::Bar]),
                openingFilter: OpeningFilter::AnyTime,
            ),
            loginState: LoginState::LoggedOut,
            userPictureUrl: null,
        );
        $without = $this->document(
            page: new ErrorPage(404),
            loginState: LoginState::LoggedOut,
            userPictureUrl: null,
        );

        foreach (['id="searchButtonDesktop"', 'id="searchButtonMobile"', 'id="searchInput"'] as $element) {
            $this->assertStringContainsString($element, $with);
            $this->assertStringNotContainsString($element, $without);
        }
    }

    public function test_the_error_page_shows_the_status(): void
    {
        $this->assertStringContainsString('<div>503</div>', new DogCafeSite()->errorPage(503)->body()->markup);
    }

    private function document(Page $page, LoginState $loginState, ?SafeUrl $userPictureUrl): string
    {
        return new DogCafeSite()->document(
            page: $page,
            loginState: $loginState,
            userPictureUrl: $userPictureUrl,
            html: SafeHtml::fill(template: "<script></script>\n", values: []),
        )->markup;
    }
}
