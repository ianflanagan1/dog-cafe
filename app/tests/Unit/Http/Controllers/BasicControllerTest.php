<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Http\Controllers\BasicController;
use PHPUnit\Framework\TestCase;

final class BasicControllerTest extends TestCase
{
    public function test_the_docs_are_a_permanent_redirect_to_their_external_page(): void
    {
        $response = new BasicController()->docs();

        $this->assertSame(301, $response->status);
        $this->assertSame(
            ['location' => 'https://guiltless-pheasant-a99.notion.site/URLS-5bb81775fcbd4fbdac1910142f785f9f'],
            $response->headers,
        );
    }
}
