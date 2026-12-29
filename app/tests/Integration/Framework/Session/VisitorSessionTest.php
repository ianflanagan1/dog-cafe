<?php

declare(strict_types=1);

namespace Tests\Integration\Framework\Session;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\RedisSessions;
use IanFlanagan\PhpSessions\Session;
use IanFlanagan\PhpSessions\SessionLifetimes;
use IanFlanagan\PhpSessions\SessionSaveError;
use LogicException;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;
use Tests\Integration\TestRedis;

/**
 * A visitor's session on a real server.
 */
final class VisitorSessionTest extends TestCase
{
    private Browser $browser;

    #[Override]
    protected function setUp(): void
    {
        $result = SessionLifetimes::parse(idleSeconds: 3600, longestSeconds: 3600);

        if (!$result instanceof Success) {
            throw new LogicException('Not lifetimes');
        }

        $this->browser = Browser::withoutCookiesFor(
            sessions: new RedisSessions(
                redis: TestRedis::database(),
                keyPrefix: 'test:session:',
                lifetimes: $result->value,
            ),
            sessionLifetimes: $result->value,
        );
        $visitorSession = $this->browser->request();
        $visitorSession->replace(['a' => '1']);
        $this->browser->receive($visitorSession);
    }

    public function test_a_later_request_finds_the_session_that_was_started(): void
    {
        $this->assertSame(['a' => '1'], $this->browser->request()->current()?->entries);
    }

    public function test_changes_by_two_requests_at_once_are_both_kept(): void
    {
        $first = $this->browser->request();
        $second = $this->browser->request();
        $this->assertSame($first->current()?->entries, $second->current()?->entries);

        $this->assertInstanceOf(
            Success::class,
            $first->change(
                static fn (Session $session): Session => $session->with('a', ($session->entry('a') ?? '') . '+first'),
            ),
        );
        $this->assertInstanceOf(
            Success::class,
            $second->change(
                static fn (Session $session): Session => $session->with('a', ($session->entry('a') ?? '') . '+second'),
            ),
        );

        $this->assertSame('1+first+second', $this->browser->request()->current()?->entry('a'));
    }

    public function test_an_entry_is_taken_by_only_one_of_two_requests(): void
    {
        $first = $this->browser->request();
        $second = $this->browser->request();
        $this->assertSame($first->current()?->entries, $second->current()?->entries);

        $this->assertSame('1', $first->take('a'));
        $this->assertNull($second->take('a'));
    }

    public function test_an_ended_session_is_not_brought_back_by_a_slower_request(): void
    {
        $slower = $this->browser->request();
        $this->assertInstanceOf(Session::class, $slower->current());

        $this->browser->request()->end();
        $result = $slower->change(static fn (Session $session): Session => $session->with('a', '2'));

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(SessionSaveError::Gone, $result->error);
        $this->assertNotInstanceOf(Session::class, $this->browser->request()->current());
    }
}
