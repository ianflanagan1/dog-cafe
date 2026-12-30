<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use App\Framework\Session\Auth;
use App\Framework\Session\LoginState;
use IanFlanagan\PhpHttpServer\Cookie;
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
        yield 'an ID that only starts with a number' => [['user' => '7 dogs']];
        yield 'an ID of zero' => [['user' => '0']];
        yield 'an ID less than zero' => [['user' => '-1']];
    }

    public function test_a_later_request_has_the_user_who_logged_in_until_they_log_out(): void
    {
        $browser = Browser::withoutCookies();
        $browser->receive(new Auth($browser->request())->login(id: 7, picture: 'me.jpg'));

        $auth = new Auth($browser->request());
        $this->assertSame(7, $auth->id());
        $this->assertSame('me.jpg', $auth->picture());

        $this->assertInstanceOf(Cookie::class, $auth->logout());
        $this->assertSame(LoginState::LoggedOut, $auth->loginState());
        $this->assertSame(LoginState::LoggedOut, new Auth($browser->request())->loginState());
    }

    public function test_a_user_may_have_no_picture(): void
    {
        $browser = Browser::withoutCookies();
        $browser->receive(new Auth($browser->request())->login(id: 7, picture: null));

        $auth = new Auth($browser->request());
        $this->assertSame(7, $auth->id());
        $this->assertNull($auth->picture());
    }

    public function test_logging_in_makes_a_session_id_known_before_worthless(): void
    {
        $browser = Browser::withoutCookies();
        $browser->receive($browser->request()->replace(['a' => '1']));
        $known = $browser->request();

        $browser->receive(new Auth($browser->request())->login(id: 7, picture: null));

        $this->assertSame(LoginState::LoggedOut, new Auth($known)->loginState());
        $this->assertNull($known->current());
        $this->assertNull($browser->request()->current()?->entry('a'));
    }

    /**
     * @param non-empty-array<non-empty-string, string> $entries
     */
    #[DataProvider('entriesOfNoUser')]
    public function test_nobody_is_logged_in_when_the_session_holds_no_user(array $entries): void
    {
        $browser = Browser::withoutCookies();
        $browser->receive($browser->request()->replace($entries));

        $this->assertSame(LoginState::LoggedOut, new Auth($browser->request())->loginState());
    }
}
