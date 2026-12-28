<?php

declare(strict_types=1);

namespace Tests\Unit\IpLocation;

use App\IpLocation\ServedArea;
use PHPUnit\Framework\TestCase;

final class ServedAreaTest extends TestCase
{
    public function test_the_uk_and_the_crown_dependencies_are_served(): void
    {
        $this->assertTrue(ServedArea::includes('GB'));
        $this->assertTrue(ServedArea::includes('IM'));
        $this->assertTrue(ServedArea::includes('JE'));
        $this->assertTrue(ServedArea::includes('GG'));
    }

    public function test_other_countries_are_not_served(): void
    {
        $this->assertFalse(ServedArea::includes('IE'));
        $this->assertFalse(ServedArea::includes('US'));
    }
}
