<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Validation\Rules\RequiredRule;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequiredRuleTest extends TestCase
{
    private const string FIELD = 'field';

    /**
     * @return Iterator<non-empty-string, array{value: mixed}>
     */
    public static function cases_to_test_rule_passes(): Iterator
    {
        yield 'Non-empty string' => [
            'value' => 'abcd',
        ];
        yield 'Empty string' => [
            'value' => '',
        ];
        yield 'Int' => [
            'value' => 4,
        ];
        yield 'Float' => [
            'value' => 4.1,
        ];
        yield 'True' => [
            'value' => true,
        ];
        yield 'False' => [
            'value' => false,
        ];
        yield 'Array' => [
            'value' => ['a', 'b'],
        ];
        yield 'Nested array' => [
            'value' => [['a', 'b'], ['a', 'b']],
        ];
    }

    #[DataProvider('cases_to_test_rule_passes')]
    public function test_rule_passes(mixed $value): void
    {
        $result = new RequiredRule()->validate(self::FIELD, $value);

        $this->assertNull($result);
    }

    /**
     * @return Iterator<non-empty-string, array{value: mixed}>
     */
    public static function cases_to_test_rule_fails(): Iterator
    {
        yield 'Null' => [
            'value' => null,
        ];
    }

    #[DataProvider('cases_to_test_rule_fails')]
    public function test_rule_fails(mixed $value): void
    {
        $result = new RequiredRule()->validate(self::FIELD, $value);

        $this->assertInstanceOf(Error::class, $result);
        $this->assertSame(ErrorCode::RequiredParameterMissing, $result->code);
        $this->assertStringContainsString(self::FIELD, $result->message);
    }
}
