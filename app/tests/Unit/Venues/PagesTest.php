<?php

declare(strict_types=1);

namespace Tests\Unit\Venues;

use App\Venues\Pages;
use PHPUnit\Framework\TestCase;

final class PagesTest extends TestCase
{
    public function test_the_last_page_may_be_part_full(): void
    {
        $this->assertSame(
            0,
            Pages::count(items: 0, pageSize: 20),
        );
        $this->assertSame(
            1,
            Pages::count(items: 1, pageSize: 20),
        );
        $this->assertSame(
            1,
            Pages::count(items: 20, pageSize: 20),
        );
        $this->assertSame(
            2,
            Pages::count(items: 21, pageSize: 20),
        );
    }
}
