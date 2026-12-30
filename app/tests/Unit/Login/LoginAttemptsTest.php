<?php

declare(strict_types=1);

namespace Tests\Unit\Login;

use App\Framework\Session\Auth;
use App\Framework\Session\VisitorSession;
use App\Login\LoginAttempts;
use App\Login\LoginProviderError;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;
use Tests\Fakes\Instants;

final class LoginAttemptsTest extends TestCase
{
    private Browser $browser;

    private FakeLog $fakeLog;

    #[Override]
    protected function setUp(): void
    {
        $this->browser = Browser::withoutCookies();
        $this->fakeLog = new FakeLog();
    }

    public function test_each_open_login_page_returns_to_the_page_it_was_opened_from_and_once_only(): void
    {
        $bath = $this->begin(location: '/list/Bath', second: 0);
        $york = $this->begin(location: '/list/York?page=2&open_now=', second: 1);

        $this->assertSame('/list/Bath', $this->finish($bath));
        $this->assertSame('/list/York?page=2&open_now=', $this->finish($york));
        $this->assertNull($this->finish($bath));
    }

    public function test_the_page_to_return_to_may_have_spaces_in_its_address(): void
    {
        $this->assertSame(
            '/list/Bury St Edmunds',
            $this->finish($this->begin(location: '/list/Bury St Edmunds', second: 0)),
        );
    }

    public function test_a_login_that_the_visitor_did_not_begin_cannot_be_finished(): void
    {
        $state = $this->begin(location: '/', second: 0);
        $this->assertNull($this->loginAttempts(visitorSession: Browser::withoutCookies()->request(), second: 0)->finish(
            $state,
        )?->address);
        $this->assertNull($this->finish(''));
        $this->assertNull($this->finish('another'));
    }

    public function test_only_the_last_ten_can_be_finished(): void
    {
        $oldest = $this->begin(location: '/oldest', second: 0);
        $next = $this->begin(location: '/next', second: 1);

        for ($second = 2; $second < 10; ++$second) {
            $this->assertNotSame(
                '',
                $this->begin("/{$second}", $second),
            );
        }

        $last = $this->begin(location: '/last', second: 10);

        $this->assertNull($this->finish($oldest));
        $this->assertSame('/next', $this->finish($next));
        $this->assertSame('/last', $this->finish($last));
    }

    public function test_the_ten_begun_last_are_kept_whatever_order_they_were_stored_in(): void
    {
        $last = $this->begin(location: '/last', second: 30);
        $oldest = $this->begin(location: '/oldest', second: 0);
        $this->beginNine();

        $this->assertNull($this->finish($oldest));
        $this->assertSame('/last', $this->finish($last));
    }

    public function test_opening_the_login_page_many_times_leaves_a_user_logged_in(): void
    {
        $this->browser->receive(new Auth($this->browser->request())->login(id: 7, picture: null));
        $this->assertNotSame(
            '',
            $this->begin(location: '/oldest', second: 0),
        );
        $this->beginNine();

        $this->assertSame(7, new Auth($this->browser->request())->id());
    }

    public function test_opening_the_login_page_leaves_a_user_logged_in(): void
    {
        $this->browser->receive(new Auth($this->browser->request())->login(id: 7, picture: null));

        $this->assertSame(
            '/',
            $this->finish($this->begin(location: null, second: 0)),
        );
        $this->assertSame(7, new Auth($this->browser->request())->id());
    }

    public function test_a_failure_is_told_once(): void
    {
        $this->assertNotSame(
            '',
            $this->begin(location: null, second: 0),
        );
        $this->loginAttempts(visitorSession: $this->browser->request(), second: 0)->keepFailure(
            LoginProviderError::NoEmail,
        );

        $this->assertSame(
            LoginProviderError::NoEmail,
            $this->loginAttempts(visitorSession: $this->browser->request(), second: 0)->takeFailure(),
        );
        $this->assertNotInstanceOf(
            LoginProviderError::class,
            $this->loginAttempts(visitorSession: $this->browser->request(), second: 0)->takeFailure(),
        );
        $this->assertSame([], $this->fakeLog->events);
    }

    public function test_a_failure_that_cannot_be_kept_is_logged(): void
    {
        $this->loginAttempts(visitorSession: $this->browser->request(), second: 0)->keepFailure(
            LoginProviderError::NoEmail,
        );

        EqualityAssertion::assertEqual(
            expected: [LogEvent::of(
                level: LogLevel::Warning,
                message: "A visitor won't be told why their login failed",
                fields: ['error' => 'Gone'],
            )],
            actual: $this->fakeLog->events,
        );
    }

    /**
     * Begins a login in each of the seconds 1 to 9.
     */
    private function beginNine(): void
    {
        for ($second = 1; $second < 10; ++$second) {
            $this->assertNotSame(
                '',
                $this->begin("/{$second}", $second),
            );
        }
    }

    /**
     * @param ?non-empty-string $location
     * @param int<0, 59> $second When the page is opened
     */
    private function begin(?string $location, int $second): string
    {
        $loginAttempts = $this->loginAttempts($this->browser->request(), $second);
        $state = $loginAttempts->newState();
        $this->browser->receive($loginAttempts->begin($state, $location));

        return $state;
    }

    private function finish(string $state): ?string
    {
        $safeUrl = $this->loginAttempts(visitorSession: $this->browser->request(), second: 0)->finish($state);

        return $safeUrl instanceof SafeUrl ? $safeUrl->address : null;
    }

    /**
     * @param int<0, 59> $second
     */
    private function loginAttempts(VisitorSession $visitorSession, int $second): LoginAttempts
    {
        return new LoginAttempts(
            visitorSession: $visitorSession,
            randomness: new SystemRandomness(),
            clock: new FakeClock(Instants::utc(sprintf('2026-01-09 14:30:%02d', $second))),
            log: $this->fakeLog,
        );
    }
}
