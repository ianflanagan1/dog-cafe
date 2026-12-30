<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\ApiResponse;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ApiResponseTest extends TestCase
{
    public function test_what_can_not_be_json_is_refused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("A response can't be made JSON: ");

        self::fail('It gave ' . get_debug_type(ApiResponse::of(ResponseStatus::Ok, ['name' => "\xFF"])));
    }
}
