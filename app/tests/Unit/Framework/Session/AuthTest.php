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
use Tests\Fakes\ArraySession;

final class AuthTest extends TestCase
{
    /**
     * @return Iterator<string, array{mixed}>
     */
    public static function sessionValuesThatAreNoUser(): Iterator
    {
        yield 'nothing' => [null];
        yield 'not an array' => ['1'];
        yield 'no id' => [['picture' => 'me.jpg']];
        yield 'an id that is not an int' => [['id' => '1', 'picture' => null]];
        yield 'an id of zero' => [['id' => 0, 'picture' => null]];
    }

    public function test_a_later_request_of_the_session_has_the_user_who_logged_in(): void
    {
        $session = new ArraySession();
        new Auth($session)->login(id: 7, picture: 'me.jpg');

        $auth = new Auth($session);

        $this->assertSame(7, $auth->id());
        $this->assertSame('me.jpg', $auth->picture());
    }

    public function test_logging_in_gives_the_session_a_new_id_so_that_one_known_before_is_worthless(): void
    {
        $session = new ArraySession();
        new Auth($session)->login(id: 7, picture: null);

        $this->assertSame(1, $session->regenerations);
    }

    #[DataProvider('sessionValuesThatAreNoUser')]
    public function test_nobody_is_logged_in_when_the_session_holds_no_user(mixed $stored): void
    {
        $session = new ArraySession();
        $session->put('appUserId', $stored);

        $this->assertSame(LoginState::LoggedOut, new Auth($session)->loginState());
    }

    public function test_a_page_for_users_is_refused_to_a_visitor(): void
    {
        $this->expectException(UnauthenticatedException::class);

        new Auth(new ArraySession())->guard(VisitorResponse::LoginPage);
    }

    public function test_a_visitor_has_no_user_for_a_page_to_be_for(): void
    {
        $this->expectException(UnauthenticatedException::class);

        self::fail('It gave ' . new Auth(new ArraySession())->guardedId(VisitorResponse::Unauthorized));
    }

    public function test_a_page_for_users_is_told_which_user_it_is_for(): void
    {
        $auth = new Auth(new ArraySession());
        $auth->login(id: 7, picture: null);

        $this->assertSame(7, $auth->guardedId(VisitorResponse::LoginPage));
    }
}
