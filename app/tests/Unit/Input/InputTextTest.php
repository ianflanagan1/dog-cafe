<?php

declare(strict_types=1);

namespace Tests\Unit\Input;

use App\Input\InputText;
use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpResultType\Success;
use PHPUnit\Framework\TestCase;

final class InputTextTest extends TestCase
{
    public function test_text_as_long_as_is_allowed_is_accepted(): void
    {
        $this->assertSame('abc', $this->read('name=abc'));
    }

    public function test_longer_text_is_refused_with_the_limit(): void
    {
        $this->assertSame("`name` can't be longer than 3 characters", $this->read('name=abcd'));
    }

    public function test_no_text_is_refused(): void
    {
        $this->assertSame('`name` is required', $this->read('name='));
        $this->assertSame('`name` is required', $this->read(''));
    }

    /**
     * The text of the field, or the message of its error.
     */
    private function read(string $query): string
    {
        $result = InputText::required(
            requestFields: RequestFields::fromUrlEncoded($query),
            name: 'name',
            longest: 3,
        );

        return $result instanceof Success ? $result->value : $result->error->message;
    }
}
