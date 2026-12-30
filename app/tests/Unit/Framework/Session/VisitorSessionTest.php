<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\FakeSessions;
use IanFlanagan\PhpSessions\Session;
use IanFlanagan\PhpSessions\SessionLifetimes;
use IanFlanagan\PhpSessions\SessionSaveError;
use LogicException;
use Override;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\Browser;
use Tests\Fakes\InterruptedSessions;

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

        $this->interruptedSessions = new InterruptedSessions(new FakeSessions($result->value));
        $this->browser = Browser::withoutCookiesFor($this->interruptedSessions, $result->value);
    }

    public function test_a_visitor_has_no_session_until_one_is_started(): void
    {
        $this->assertNotInstanceOf(Session::class, $this->browser->request()->current());
    }

    public function test_a_later_request_finds_the_session_that_was_started(): void
    {
        $this->start(['a' => '1']);

        $this->assertSame('1', $this->browser->request()->current()?->entry('a'));
    }

    public function test_a_session_that_takes_the_place_of_another_leaves_nothing_of_it(): void
    {
        $this->start(['a' => '1']);
        $before = $this->browser->request();

        $this->start(['b' => '2']);

        $this->assertNotInstanceOf(Session::class, $before->current());
        $this->assertSame(['b' => '2'], $this->browser->request()->current()?->entries);
    }

    public function test_changes_by_two_requests_at_once_are_both_kept(): void
    {
        $this->start(['a' => '1']);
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
        $this->start(['a' => '1']);
        $result = $this->browser->request()->change(function (Session $session): Session {
            $this->assertInstanceOf(Cookie::class, $this->browser->request()->end());

            return $session->with('a', '2');
        });

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(SessionSaveError::Gone, $result->error);
        $this->assertNotInstanceOf(Session::class, $this->browser->request()->current());
    }

    public function test_an_ended_session_is_not_brought_back_by_a_slower_request(): void
    {
        $this->start(['a' => '1']);
        $slower = $this->browser->request();
        $this->assertInstanceOf(Session::class, $slower->current());

        $this->assertInstanceOf(Cookie::class, $this->browser->request()->end());
        $result = $slower->change(static fn (Session $session): Session => $session->with('a', '2'));

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(SessionSaveError::Gone, $result->error);
        $this->assertNotInstanceOf(Session::class, $this->browser->request()->current());
    }

    public function test_an_entry_is_taken_by_only_one_of_two_requests(): void
    {
        $this->start(['a' => '1']);
        $this->interruptedSessions->beforeTheNextSave(fn (): ?string => $this->browser->request()->take('a'));

        $this->assertNull($this->browser->request()->take('a'));
        $this->assertSame('1', $this->interruptedSessions->interruptionGave);
        $this->assertNull($this->browser->request()->take('a'));
    }

    public function test_a_change_that_other_requests_keep_overtaking_is_given_up_after_three_attempts(): void
    {
        $this->start(['a' => '1']);
        $this->changeBeforeEverySave();

        $result = $this->browser->request()->change(
            static fn (Session $session): Session => $session->with('a', 'this'),
        );

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(SessionSaveError::EntryChanged, $result->error);
        $this->assertSame('1+other+other+other', $this->browser->request()->current()?->entry('a'));
    }

    public function test_a_session_that_other_requests_keep_changing_cannot_be_replaced(): void
    {
        $this->start(['a' => '1']);
        $this->changeBeforeEverySave();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("A new session wasn't saved: EntryChanged");
        $this->start(['b' => '2']);
    }

    public function test_ending_a_session_has_the_browser_delete_its_cookie(): void
    {
        $this->start(['a' => '1']);

        $visitorSession = $this->browser->request();
        $cookie = $visitorSession->end();

        $this->assertNotInstanceOf(Session::class, $visitorSession->current());
        $this->assertStringContainsString('session=; Max-Age=0', $cookie->text ?? '');
    }

    public function test_ending_a_session_that_another_request_replaced_leaves_the_new_cookie_alone(): void
    {
        $this->start(['a' => '1']);
        $slower = $this->browser->request();
        $this->start(['b' => '2']);

        $this->assertNotInstanceOf(Cookie::class, $slower->end());
    }

    /**
     * Has another request change the entry `a` before each save from now on.
     */
    private function changeBeforeEverySave(): void
    {
        $this->interruptedSessions->beforeTheNextSave(function (): ?string {
            $this->assertInstanceOf(
                Success::class,
                $this->browser->request()->change(
                    static fn (Session $session): Session => $session->with(
                        name: 'a',
                        text: ($session->entry('a') ?? '') . '+other',
                    ),
                ),
            );
            $this->changeBeforeEverySave();

            return null;
        });
    }

    /**
     * @param non-empty-array<non-empty-string, string> $entries
     */
    private function start(array $entries): void
    {
        $this->browser->receive($this->browser->request()->replace($entries));
    }
}
