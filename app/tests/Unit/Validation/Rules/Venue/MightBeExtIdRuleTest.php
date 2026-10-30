<?php

declare(strict_types=1);

namespace Tests\Unit\Validation\Rules\Venue;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Validation\Rules\Venue\MightBeExtIdRule;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MightBeExtIdRuleTest extends TestCase
{
    private const string FIELD = 'field';

    /**
     * @return Iterator<non-empty-string, array{value: string}>
     */
    public static function cases_to_test_rule_passes(): Iterator
    {
        yield '22-character alpha-numeric string' => [
            'value' => 'abcdefghijklmnopqrstuv',
        ];
    }

    #[DataProvider('cases_to_test_rule_passes')]
    public function test_rule_passes(string $value): void
    {
        $result = new MightBeExtIdRule()->validate(self::FIELD, $value);

        $this->assertNull($result);
    }

    /**
     * @return Iterator<non-empty-string, array{value: string}>
     */
    public static function cases_to_test_rule_fails(): Iterator
    {
        yield '21-character alpha-numeric string' => [
            'value' => 'abcdefghijklmnopqrstu',
        ];
        yield '23-character alpha-numeric string' => [
            'value' => 'abcdefghijklmnopqrstuvw',
        ];
        yield '22-character non-alpha-numeric string' => [
            'value' => 'a-cdefghijklmnopqrstuv',
        ];
    }

    #[DataProvider('cases_to_test_rule_fails')]
    public function test_rule_fails(string $value): void
    {
        $result = new MightBeExtIdRule()->validate(self::FIELD, $value);

        $this->assertInstanceOf(Error::class, $result);
        $this->assertSame(ErrorCode::ParameterInvalidValue, $result->code);
        $this->assertStringContainsString(self::FIELD, $result->message);
    }
}
