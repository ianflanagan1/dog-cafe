<?php

declare(strict_types=1);

namespace Tests\Unit\OpeningHours;

use App\OpeningHours\OpenBetween;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OpenBetweenTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{non-empty-string, bool}>
     */
    public static function closingTimes(): Iterator
    {
        yield 'later than it opens' => ['12:01', false];
        yield 'the time it opens' => ['12:00', true];
        yield 'earlier than it opens' => ['00:00', true];
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string, bool}>
     */
    public static function times(): Iterator
    {
        yield 'before it opens' => ['11:59', true];
        yield 'when it opens' => ['12:00', false];
        yield 'after it opens' => ['12:01', false];
    }

    /**
     * @param non-empty-string $closes
     */
    #[DataProvider('closingTimes')]
    public function test_a_closing_time_no_later_than_the_opening_one_is_on_the_next_day(string $closes, bool $isNextDay): void
    {
        $this->assertSame(
            $isNextDay,
            OpenBetween::of('12:00', $closes)->closesTheNextDay(),
        );
    }

    /**
     * @param non-empty-string $time
     */
    #[DataProvider('times')]
    public function test_a_venue_opens_after_the_times_before_its_opening_one(string $time, bool $isAfter): void
    {
        $this->assertSame(
            $isAfter,
            OpenBetween::of('12:00', '17:00')->opensAfter($time),
        );
    }
}
