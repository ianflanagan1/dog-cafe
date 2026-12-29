<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\Session;
use IanFlanagan\PhpSessions\SessionSaveError;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;

final class VisitorSessionTest extends TestCase
{
    private Browser $browser;

    #[Override]
    protected function setUp(): void
    {
        $this->browser = Browser::withoutCookies();
    }

    public function test_a_visitor_has_no_session_or_cookie_until_one_is_started(): void
    {
        $visitorSession = $this->browser->request();

        $this->assertNotInstanceOf(Session::class, $visitorSession->current());
        $this->assertNotInstanceOf(Cookie::class, $visitorSession->cookie);
    }

    public function test_a_later_request_finds_the_session_that_was_started(): void
    {
        $this->start(['a' => '1']);

        $visitorSession = $this->browser->request();

        $this->assertSame('1', $visitorSession->current()?->entry('a'));
        $this->assertNotInstanceOf(Cookie::class, $visitorSession->cookie);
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

    public function test_an_ended_session_is_not_brought_back_by_a_slower_request(): void
    {
        $this->start(['a' => '1']);
        $slower = $this->browser->request();
        $this->assertInstanceOf(Session::class, $slower->current());

        $this->browser->request()->end();
        $result = $slower->change(static fn (Session $session): Session => $session->with('a', '2'));

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(SessionSaveError::Gone, $result->error);
        $this->assertNotInstanceOf(Session::class, $this->browser->request()->current());
    }

    public function test_an_entry_is_taken_by_only_one_of_two_requests(): void
    {
        $this->start(['a' => '1']);
        $first = $this->browser->request();
        $second = $this->browser->request();
        $this->assertSame($first->current()?->entries, $second->current()?->entries);

        $this->assertSame('1', $first->take('a'));
        $this->assertNull($second->take('a'));
        $this->assertNull($this->browser->request()->take('a'));
    }

    public function test_ending_a_session_has_the_browser_delete_its_cookie(): void
    {
        $this->start(['a' => '1']);

        $visitorSession = $this->browser->request();
        $visitorSession->end();

        $this->assertNotInstanceOf(Session::class, $visitorSession->current());
        $this->assertStringContainsString('session=; Max-Age=0', $visitorSession->cookie->text ?? '');
    }

    public function test_ending_a_session_that_another_request_replaced_leaves_the_new_cookie_alone(): void
    {
        $this->start(['a' => '1']);
        $slower = $this->browser->request();
        $this->start(['b' => '2']);

        $slower->end();

        $this->assertNotInstanceOf(Cookie::class, $slower->cookie);
    }

    /**
     * @param non-empty-array<non-empty-string, string> $entries
     */
    private function start(array $entries): void
    {
        $visitorSession = $this->browser->request();
        $visitorSession->replace($entries);
        $this->browser->receive($visitorSession);
    }
}
