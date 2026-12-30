<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Views\SettingsPage;
use PHPUnit\Framework\TestCase;

final class SettingsPageTest extends TestCase
{
    public function test_each_form_carries_its_own_token(): void
    {
        $body = new SettingsPage('logout-token', 'delete-token')->body()->markup;

        $this->assertMatchesRegularExpression(
            '#action="/logout">\s+<input type="hidden" name="logout_form_token" value="logout-token"/>#',
            $body,
        );
        $this->assertMatchesRegularExpression(
            '#action="/account">\s+<input type="hidden" name="delete_form_token" value="delete-token"/>#',
            $body,
        );
    }

    public function test_the_page_is_titled(): void
    {
        $this->assertSame(
            "<title>Settings</title>\n    <link rel=\"canonical\" href=\"/settings\" />",
            new SettingsPage('a', 'b')->head()->markup,
        );
    }

    public function test_there_is_no_search(): void
    {
        $this->assertFalse(new SettingsPage('a', 'b')->hasSearch());
    }
}
