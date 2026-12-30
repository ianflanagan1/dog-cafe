<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Errors;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ErrorTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{ErrorCode, string}>
     */
    public static function messages(): Iterator
    {
        yield 'missing' => [ErrorCode::RequiredParameterMissing, '`town` is required'];
        yield 'not valid' => [ErrorCode::ParameterInvalidValue, 'Value given for `town` is not valid'];
        yield 'too short' => [ErrorCode::ParameterTooShort, "`town` can't be shorter than 3"];
        yield 'too long' => [ErrorCode::ParameterTooLong, "`town` can't be longer than 3"];
        yield 'too small' => [ErrorCode::ParameterTooSmall, "`town` can't be smaller than 3"];
        yield 'too large' => [ErrorCode::ParameterTooLarge, "`town` can't be larger than 3"];
        yield 'not found' => [ErrorCode::ItemNotFound, 'Item not found'];
        yield 'not logged in' => [ErrorCode::NotLoggedIn, 'Not logged in'];
        yield 'system error' => [ErrorCode::SystemError, 'System error'];
    }

    #[DataProvider('messages')]
    public function test_each_code_has_its_message(ErrorCode $errorCode, string $message): void
    {
        $this->assertSame(
            $message,
            $errorCode->message(['field' => 'town', 'parameter' => 3]),
        );
    }

    public function test_a_message_with_a_placeholder_left_unfilled_is_a_bug(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing placeholder in error message: :parameter');

        self::fail('It gave ' . ErrorCode::ParameterTooLong->message(['field' => 'town']));
    }

    public function test_an_error_has_its_codes_message_with_each_placeholder_filled(): void
    {
        $error = Error::of(ErrorCode::RequiredParameterMissing, ['field' => 'town']);

        $this->assertSame(
            ['code' => 1, 'message' => '`town` is required'],
            $error->toArray(),
        );
    }
}
