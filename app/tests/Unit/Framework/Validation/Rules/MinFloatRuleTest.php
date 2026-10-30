<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Validation\Rules\MinFloatRule;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MinFloatRuleTest extends TestCase
{
    private const string FIELD = 'field';

    /**
     * @return Iterator<non-empty-string, array{limit: float, value: float}>
     */
    public static function cases_to_test_rule_passes(): Iterator
    {
        yield 'Positive integer limit; equal value' => [
            'limit' => 5,
            'value' => 5,
        ];
        yield 'Positive integer limit; higher value' => [
            'limit' => 5,
            'value' => 5.1,
        ];
        yield 'Positive float limit; equal value' => [
            'limit' => 5.5,
            'value' => 5.5,
        ];
        yield 'Positive float limit; higher value' => [
            'limit' => 5.5,
            'value' => 5.6,
        ];
        yield 'Positive float limit; value lower by epsilon' => [
            'limit' => 5.5,
            'value' => 5.49999999999999,
        ];
        yield 'Zero limit; equal value' => [
            'limit' => 0,
            'value' => 0,
        ];
        yield 'Zero limit; higher value' => [
            'limit' => 0,
            'value' => 1.1,
        ];
        yield 'Negative integer limit; equal value' => [
            'limit' => -2,
            'value' => -2,
        ];
        yield 'Negative integer limit; higher value' => [
            'limit' => -2,
            'value' => -1,
        ];
        yield 'Negative float limit; equal value' => [
            'limit' => -2.5,
            'value' => -2.5,
        ];
        yield 'Negative float limit; higher value' => [
            'limit' => -2.5,
            'value' => -1.2,
        ];
    }

    #[DataProvider('cases_to_test_rule_passes')]
    public function test_rule_passes(float $limit, float $value): void
    {
        $result = new MinFloatRule($limit)->validate(self::FIELD, $value);

        $this->assertNull($result);
    }

    /**
     * @return Iterator<non-empty-string, array{limit: float, value: float}>
     */
    public static function cases_to_test_rule_fails(): Iterator
    {
        yield 'Positive integer limit, lower value' => [
            'limit' => 5,
            'value' => 4.9,
        ];
        yield 'Positive float limit, lower value' => [
            'limit' => 5.5,
            'value' => 5.4,
        ];
        yield 'Zero limit, lower value' => [
            'limit' => 0,
            'value' => -0.2,
        ];
        yield 'Negative integer limit, lower value' => [
            'limit' => -2,
            'value' => -2.2,
        ];
        yield 'Negative float limit, lower value' => [
            'limit' => -2.5,
            'value' => -2.7,
        ];
    }

    #[DataProvider('cases_to_test_rule_fails')]
    public function test_rule_fails(float $limit, float $value): void
    {
        $result = new MinFloatRule($limit)->validate(self::FIELD, $value);

        $this->assertInstanceOf(Error::class, $result);
        $this->assertSame(ErrorCode::ParameterTooSmall, $result->code);
        $this->assertStringContainsString(self::FIELD, $result->message);
        $this->assertStringContainsString((string) $limit, $result->message);
    }
}
