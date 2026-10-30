<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Validation\Rules\MinIntRule;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MinIntRuleTest extends TestCase
{
    private const string FIELD = 'field';

    /**
     * @return Iterator<non-empty-string, array{limit: int, value: int}>
     */
    public static function cases_to_test_rule_passes(): Iterator
    {
        yield 'Positive limit; equal value' => [
            'limit' => 5,
            'value' => 5,
        ];
        yield 'Positive  limit; higher value' => [
            'limit' => 5,
            'value' => 7,
        ];
        yield 'Zero limit; equal value' => [
            'limit' => 0,
            'value' => 0,
        ];
        yield 'Zero limit; higher value' => [
            'limit' => 0,
            'value' => 1,
        ];
        yield 'Negative limit; equal value' => [
            'limit' => -2,
            'value' => -2,
        ];
        yield 'Negative limit; higher value' => [
            'limit' => -2,
            'value' => -1,
        ];
    }

    #[DataProvider('cases_to_test_rule_passes')]
    public function test_rule_passes(int $limit, int $value): void
    {
        $result = new MinIntRule($limit)->validate(self::FIELD, $value);

        $this->assertNull($result);
    }

    /**
     * @return Iterator<non-empty-string, array{limit: int, value: int}>
     */
    public static function cases_to_test_rule_fails(): Iterator
    {
        yield 'Positive  limit, lower value' => [
            'limit' => 5,
            'value' => 3,
        ];
        yield 'Zero limit, lower value' => [
            'limit' => 0,
            'value' => -2,
        ];
        yield 'Negative  limit, lower value' => [
            'limit' => -2,
            'value' => -6,
        ];
    }

    #[DataProvider('cases_to_test_rule_fails')]
    public function test_rule_fails(int $limit, int $value): void
    {
        $result = new MinIntRule($limit)->validate(self::FIELD, $value);

        $this->assertInstanceOf(Error::class, $result);
        $this->assertSame(ErrorCode::ParameterTooSmall, $result->code);
        $this->assertStringContainsString(self::FIELD, $result->message);
        $this->assertStringContainsString((string) $limit, $result->message);
    }
}
