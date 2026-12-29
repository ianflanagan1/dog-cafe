<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Support;

use App\Framework\Support\Time;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TimeTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{non-empty-string, non-empty-string}>
     */
    public static function times(): Iterator
    {
        yield 'morning' => ['09:05', '9:05 am'];
        yield 'with seconds, as the database gives it' => ['09:05:00', '9:05 am'];
        yield 'afternoon' => ['17:30', '5:30 pm'];
        yield 'midday' => ['12:00', 'midday'];
        yield 'after midday' => ['12:01', '12:01 pm'];
        yield 'midnight' => ['00:00', 'midnight'];
        yield 'midnight at the end of a day' => ['24:00:00', 'midnight'];
        yield 'after midnight' => ['00:15', '12:15 am'];
    }

    /**
     * @param non-empty-string $time
     */
    #[DataProvider('times')]
    public function test_a_time_is_written_for_a_12_hour_clock(string $time, string $written): void
    {
        $this->assertSame($written, Time::militaryToCivilianTime($time));
    }
}
