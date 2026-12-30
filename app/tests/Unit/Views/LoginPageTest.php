<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Login\LoginProviderError;
use App\Views\LoginPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use PHPUnit\Framework\TestCase;

final class LoginPageTest extends TestCase
{
    public function test_each_provider_links_to_its_own_login(): void
    {
        $loginPage = new LoginPage(
            urlGoogle: SafeUrl::fromLiteral('https://google.example/?a=1&b=2'),
            urlDiscord: SafeUrl::fromLiteral('https://discord.example/?a=1&b=2'),
            loginProviderError: null,
        );

        $this->assertStringContainsString(
            '<a id="google" href="https://google.example/?a=1&amp;b=2">',
            $loginPage->body()->markup,
        );
        $this->assertStringContainsString(
            '<a id="discord" href="https://discord.example/?a=1&amp;b=2">',
            $loginPage->body()->markup,
        );
    }

    public function test_the_page_is_titled(): void
    {
        $head = new LoginPage(
            urlGoogle: SafeUrl::fromLiteral('https://google.example'),
            urlDiscord: SafeUrl::fromLiteral('https://discord.example'),
            loginProviderError: null,
        )->head()->markup;

        $this->assertSame("<title>Login</title>\n    <link rel=\"canonical\" href=\"/login\" />", $head);
    }

    public function test_a_failed_login_is_explained(): void
    {
        $this->assertStringContainsString('role="alert"', $this->bodyAfter(LoginProviderError::NoCode));
        $this->assertStringContainsString(
            'Verify it with that provider',
            $this->bodyAfter(LoginProviderError::EmailNotVerified),
        );
        $this->assertStringContainsString('has no email address', $this->bodyAfter(LoginProviderError::NoEmail));
    }

    public function test_a_failure_the_person_can_do_nothing_about_is_explained_without_its_details(): void
    {
        $body = $this->bodyAfter(LoginProviderError::NoAnswer);

        $this->assertStringContainsString('Try again in a few minutes', $body);
        $this->assertSame($body, $this->bodyAfter(LoginProviderError::NoAccessToken));
        $this->assertSame($body, $this->bodyAfter(LoginProviderError::NoId));
    }

    public function test_nothing_is_explained_before_a_login(): void
    {
        $this->assertStringNotContainsString('role="alert"', $this->bodyAfter(null));
    }

    public function test_there_is_no_search(): void
    {
        $this->assertFalse(new LoginPage(
            urlGoogle: SafeUrl::fromLiteral('https://google.example'),
            urlDiscord: SafeUrl::fromLiteral('https://discord.example'),
            loginProviderError: null,
        )->hasSearch());
    }

    private function bodyAfter(?LoginProviderError $loginProviderError): string
    {
        return new LoginPage(
            urlGoogle: SafeUrl::fromLiteral('https://google.example'),
            urlDiscord: SafeUrl::fromLiteral('https://discord.example'),
            loginProviderError: $loginProviderError,
        )->body()->markup;
    }
}
