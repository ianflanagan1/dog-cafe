<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Support;

use App\Framework\Support\Json;
use LogicException;
use PHPUnit\Framework\TestCase;

final class JsonTest extends TestCase
{
    public function test_a_value_is_written_as_json(): void
    {
        $this->assertSame(
            '{"name":"<Caf\u00e9>","ids":[1,2]}',
            Json::of(['name' => '<Café>', 'ids' => [1, 2]]),
        );
    }

    public function test_text_that_is_not_utf_8_has_no_json(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No JSON for the value: Malformed UTF-8 characters');

        self::fail('It gave ' . Json::of("\xff"));
    }
}
