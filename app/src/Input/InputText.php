<?php

declare(strict_types=1);

namespace App\Input;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;

/**
 * Text that a request must give.
 */
final readonly class InputText
{
    private function __construct()
    {
    }

    /**
     * The text of the field. Fails when there is none, or it is longer than that.
     *
     * @param int<1, max> $longest In bytes
     * @return Success<non-empty-string>|Failure<Error>
     */
    public static function required(RequestFields $requestFields, string $name, int $longest): Success|Failure
    {
        $text = $requestFields->first($name) ?? '';

        if ($text === '') {
            return Failure::of(Error::of(ErrorCode::RequiredParameterMissing, ['field' => $name]));
        }

        return strlen($text) > $longest
            ? Failure::of(Error::of(
                code: ErrorCode::ParameterTooLong,
                placeholders: ['field' => $name, 'parameter' => "{$longest} characters"],
            ))
            : Success::of($text);
    }
}
