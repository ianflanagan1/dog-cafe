<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Support;

use App\Framework\Support\KnownGood;
use IanFlanagan\PhpRedis\DurationError;
use IanFlanagan\PhpRedis\Timeout;
use LogicException;
use PHPUnit\Framework\TestCase;

final class KnownGoodTest extends TestCase
{
    public function test_it_gives_the_value(): void
    {
        $this->assertSame(1, KnownGood::value(Timeout::fromMilliseconds(1))->milliseconds);
    }

    public function test_a_failure_is_a_bug_which_it_names(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('A value of our own is not valid: ' . DurationError::class . '::NotPositive');

        self::fail('It gave ' . KnownGood::value(Timeout::fromMilliseconds(0))->milliseconds);
    }
}
