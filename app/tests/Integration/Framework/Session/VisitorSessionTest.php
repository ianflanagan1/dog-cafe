<?php

declare(strict_types=1);

namespace Tests\Integration\Framework\Session;

use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\RedisSessions;
use IanFlanagan\PhpSessions\Session;
use IanFlanagan\PhpSessions\SessionLifetimes;
use IanFlanagan\PhpSessions\SessionSaveError;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;
use Tests\Fakes\InterruptedSessions;
use Tests\Integration\TestRedis;

/**
 * A visitor's session on a real server.
 */
#[Group('integration')]
final class VisitorSessionTest extends TestCase
{
    private Browser $browser;

    private InterruptedSessions $interruptedSessions;

    #[Override]
    protected function setUp(): void
    {
        $result = SessionLifetimes::parse(idleSeconds: 3600, longestSeconds: 3600);

        if (!$result instanceof Success) {
            throw new LogicException('Not lifetimes');
        }

        $this->interruptedSessions = new InterruptedSessions(new RedisSessions(
            redis: TestRedis::database(),
            keyPrefix: 'test:session:',
            lifetimes: $result->value,
        ));
        $this->browser = Browser::withoutCookiesFor($this->interruptedSessions, $result->value);
        $this->browser->receive($this->browser->request()->replace(['a' => '1']));
    }

    public function test_a_later_request_finds_the_session_that_was_started(): void
    {
        $this->assertSame(['a' => '1'], $this->browser->request()->current()?->entries);
    }

    public function test_changes_by_two_requests_at_once_are_both_kept(): void
    {
        $other = $this->browser->request();

        $result = $this->browser->request()->change(function (Session $session) use ($other): Session {
            if ($session->entry('a') === '1') {
                $this->assertInstanceOf(
                    Success::class,
                    $other->change(static fn (Session $found): Session => $found->with('a', '1+other')),
                );
            }

            return $session->with('a', ($session->entry('a') ?? '') . '+this');
        });

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame('1+other+this', $this->browser->request()->current()?->entry('a'));
    }

    public function test_a_session_that_ends_while_it_is_changed_stays_ended(): void
    {
        $result = $this->browser->request()->change(function (Session $session): Session {
            $this->assertInstanceOf(Cookie::class, $this->browser->request()->end());

            return $session->with('a', '2');
        });

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(SessionSaveError::Gone, $result->error);
        $this->assertNotInstanceOf(Session::class, $this->browser->request()->current());
    }

    public function test_an_entry_is_taken_by_only_one_of_two_requests(): void
    {
        $this->interruptedSessions->beforeTheNextSave(fn (): ?string => $this->browser->request()->take('a'));

        $this->assertNull($this->browser->request()->take('a'));
        $this->assertSame('1', $this->interruptedSessions->interruptionGave);
        $this->assertNull($this->browser->request()->take('a'));
    }


    public function test_an_ended_session_is_not_brought_back_by_a_slower_request(): void
    {
        $slower = $this->browser->request();
        $this->assertInstanceOf(Session::class, $slower->current());

        $this->assertInstanceOf(Cookie::class, $this->browser->request()->end());
        $result = $slower->change(static fn (Session $session): Session => $session->with('a', '2'));

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(SessionSaveError::Gone, $result->error);
        $this->assertNotInstanceOf(Session::class, $this->browser->request()->current());
    }
}
