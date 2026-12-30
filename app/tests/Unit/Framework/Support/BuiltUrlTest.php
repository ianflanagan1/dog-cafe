<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Support;

use App\Framework\Support\BuiltUrl;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BuiltUrlTest extends TestCase
{
    public function test_a_path_on_this_site_or_a_web_address_is_kept_as_it_was_built(): void
    {
        $this->assertSame('/venue/a-dog?page=2', BuiltUrl::of('/venue/a-dog?page=2')->address);
        $this->assertSame(
            'https://bucket.example/user/me.jpg',
            BuiltUrl::of('https://bucket.example/user/me.jpg')->address,
        );
    }

    public function test_any_other_address_is_a_bug(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Neither an http(s) address nor an absolute path: javascript:alert(1)');

        self::fail('It gave ' . get_debug_type(BuiltUrl::of('javascript:alert(1)')));
    }
}
