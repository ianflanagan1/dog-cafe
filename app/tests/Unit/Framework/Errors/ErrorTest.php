<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Errors;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use PHPUnit\Framework\TestCase;

final class ErrorTest extends TestCase
{
    public function test_an_error_has_its_codes_message_with_each_placeholder_filled(): void
    {
        $error = Error::of(ErrorCode::RequiredParameterMissing, ['field' => 'town']);

        $this->assertSame(
            ['code' => 1, 'message' => '`town` is required'],
            $error->toArray(),
        );
    }
}
