<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Views\SuggestSuccessPage;
use PHPUnit\Framework\TestCase;

final class SuggestSuccessPageTest extends TestCase
{
    public function test_the_visitor_is_thanked(): void
    {
        $this->assertStringContainsString('<h1>Thank you!</h1>', new SuggestSuccessPage()->body()->markup);
    }

    public function test_the_canonical_page_is_the_suggestion_form(): void
    {
        $this->assertStringContainsString(
            '<link rel="canonical" href="/suggest" />',
            new SuggestSuccessPage()->head()->markup,
        );
    }

    public function test_there_is_no_search(): void
    {
        $this->assertFalse(new SuggestSuccessPage()->hasSearch());
    }
}
