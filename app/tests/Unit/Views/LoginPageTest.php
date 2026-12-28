<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Views\LoginPage;
use PHPUnit\Framework\TestCase;

final class LoginPageTest extends TestCase
{
    public function test_each_provider_links_to_its_own_login(): void
    {
        $loginPage = new LoginPage('https://google.example/?a=1&b=2', 'https://discord.example/?a=1&b=2');

        $this->assertStringContainsString('<a id="google" href="https://google.example/?a=1&amp;b=2">', $loginPage->body()->markup);
        $this->assertStringContainsString('<a id="discord" href="https://discord.example/?a=1&amp;b=2">', $loginPage->body()->markup);
    }

    public function test_the_page_is_titled(): void
    {
        $head = new LoginPage('https://google.example', 'https://discord.example')->head()->markup;

        $this->assertSame("<title>Login</title>\n    <link rel=\"canonical\" href=\"/login\" />", $head);
    }
}
