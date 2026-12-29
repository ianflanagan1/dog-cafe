<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use App\Framework\Session\FormTokens;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;

final class FormTokensTest extends TestCase
{
    public function test_a_form_is_accepted_only_with_the_token_of_the_visitors_session(): void
    {
        $browser = Browser::withoutCookies();
        $visitorSession = $browser->request();
        $visitorSession->replace(['a' => '1']);
        $browser->receive($visitorSession);

        $token = new FormTokens($browser->request())->forPage();
        $formTokens = new FormTokens($browser->request());

        $this->assertNotSame('', $token);
        $this->assertTrue($formTokens->accept($token));
        $this->assertFalse($formTokens->accept('another'));
        $this->assertFalse($formTokens->accept(''));
        $this->assertFalse($formTokens->accept(null));
    }

    public function test_a_visitor_without_a_session_needs_no_token(): void
    {
        $formTokens = new FormTokens(Browser::withoutCookies()->request());

        $this->assertSame('', $formTokens->forPage());
        $this->assertTrue($formTokens->accept(null));
    }
}
