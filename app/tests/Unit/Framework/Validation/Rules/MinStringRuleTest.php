<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Validation\Rules\MinStringRule;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MinStringRuleTest extends TestCase
{
    private const string FIELD = 'field';

    /**
     * @return Iterator<non-empty-string, array{limit: int, value: string}>
     */
    public static function cases_to_test_rule_passes(): Iterator
    {
        yield 'Positive limit; equal value' => [
            'limit' => 5,
            'value' => '12345',
        ];
        yield 'Positive  limit; higher value' => [
            'limit' => 5,
            'value' => '123456',
        ];
    }

    #[DataProvider('cases_to_test_rule_passes')]
    public function test_rule_passes(int $limit, string $value): void
    {
        $result = new MinStringRule($limit)->validate(self::FIELD, $value);

        $this->assertNull($result);
    }

    /**
     * @return Iterator<non-empty-string, array{limit: int, value: string}>
     */
    public static function cases_to_test_rule_fails(): Iterator
    {
        yield 'Positive  limit, lower value' => [
            'limit' => 5,
            'value' => '1234',
        ];
    }

    #[DataProvider('cases_to_test_rule_fails')]
    public function test_rule_fails(int $limit, string $value): void
    {
        $result = new MinStringRule($limit)->validate(self::FIELD, $value);

        $this->assertInstanceOf(Error::class, $result);
        $this->assertSame(ErrorCode::ParameterTooShort, $result->code);
        $this->assertStringContainsString(self::FIELD, $result->message);
        $this->assertStringContainsString((string) $limit, $result->message);
    }
}
