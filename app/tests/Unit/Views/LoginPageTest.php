<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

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
        )->head()->markup;

        $this->assertSame("<title>Login</title>\n    <link rel=\"canonical\" href=\"/login\" />", $head);
    }
}
