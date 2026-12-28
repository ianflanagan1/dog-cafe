<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Views\ErrorPage;
use PHPUnit\Framework\TestCase;

final class ErrorPageTest extends TestCase
{
    public function test_the_status_is_the_title_the_content_and_the_canonical_path(): void
    {
        $errorPage = new ErrorPage(status: 404);

        $this->assertSame('/404', $errorPage->canonical()->address);
        $this->assertSame(
            "    <title>404</title>\n    <link rel=\"canonical\" href=\"/404\" />",
            $errorPage->head()->markup,
        );
        $this->assertStringContainsString('<div>404</div>', $errorPage->body()->markup);
    }
}
