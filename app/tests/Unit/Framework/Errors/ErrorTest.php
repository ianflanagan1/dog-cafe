<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Errors;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use PHPUnit\Framework\TestCase;

final class ErrorTest extends TestCase
{
    public function test_an_error_encodes_to_json_as_its_numeric_code_and_message(): void
    {
        $error = new Error(ErrorCode::RequiredParameterMissing, ['field' => 'town']);

        $this->assertSame(
            json_encode(['code' => ErrorCode::RequiredParameterMissing->value, 'message' => $error->message]),
            json_encode($error),
        );
    }
}
