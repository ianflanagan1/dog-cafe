<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use App\Framework\Session\Auth;
use App\Framework\Session\LoginState;
use App\Framework\Session\UnauthenticatedException;
use App\Framework\Session\VisitorResponse;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;

final class AuthTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{non-empty-array<non-empty-string, string>}>
     */
    public static function entriesOfNoUser(): Iterator
    {
        yield 'no user' => [['picture' => 'me.jpg']];
        yield 'an ID that is not a number' => [['user' => 'me']];
        yield 'an ID of zero' => [['user' => '0']];
        yield 'an ID less than zero' => [['user' => '-1']];
    }

    public function test_a_later_request_has_the_user_who_logged_in_until_they_log_out(): void
    {
        $browser = Browser::withoutCookies();
        $visitorSession = $browser->request();
        new Auth($visitorSession)->login(id: 7, picture: 'me.jpg');
        $browser->receive($visitorSession);

        $auth = new Auth($browser->request());
        $this->assertSame(7, $auth->id());
        $this->assertSame('me.jpg', $auth->picture());

        $auth->logout();
        $this->assertSame(LoginState::LoggedOut, $auth->loginState());
        $this->assertSame(LoginState::LoggedOut, new Auth($browser->request())->loginState());
    }

    public function test_a_user_may_have_no_picture(): void
    {
        $auth = new Auth(Browser::withoutCookies()->request());
        $auth->login(id: 7, picture: null);

        $this->assertNull($auth->picture());
    }

    public function test_logging_in_makes_a_session_id_known_before_worthless(): void
    {
        $browser = Browser::withoutCookies();
        $before = $browser->request();
        $before->replace(['a' => '1']);
        $browser->receive($before);
        $known = $browser->request();

        new Auth($browser->request())->login(id: 7, picture: null);

        $this->assertSame(LoginState::LoggedOut, new Auth($known)->loginState());
    }

    /**
     * @param non-empty-array<non-empty-string, string> $entries
     */
    #[DataProvider('entriesOfNoUser')]
    public function test_nobody_is_logged_in_when_the_session_holds_no_user(array $entries): void
    {
        $visitorSession = Browser::withoutCookies()->request();
        $visitorSession->replace($entries);

        $this->assertSame(LoginState::LoggedOut, new Auth($visitorSession)->loginState());
    }

    public function test_a_page_for_users_is_refused_to_a_visitor(): void
    {
        $this->expectException(UnauthenticatedException::class);

        new Auth(Browser::withoutCookies()->request())->guard(VisitorResponse::LoginPage);
    }

    public function test_a_visitor_has_no_user_for_a_page_to_be_for(): void
    {
        $this->expectException(UnauthenticatedException::class);

        self::fail(
            'It gave ' . new Auth(Browser::withoutCookies()->request())->guardedId(VisitorResponse::Unauthorized),
        );
    }

    public function test_a_page_for_users_is_told_which_user_it_is_for(): void
    {
        $auth = new Auth(Browser::withoutCookies()->request());
        $auth->login(id: 7, picture: null);

        $this->assertSame(7, $auth->guardedId(VisitorResponse::LoginPage));
    }
}
