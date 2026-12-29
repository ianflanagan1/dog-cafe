<?php

declare(strict_types=1);

namespace App\Venues;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;

/**
 * What an address or a request names a venue by.
 */
final readonly class VenueReference
{
    private const int EXT_ID_LENGTH = 22;

    private function __construct()
    {
    }

    /**
     * What `ext_id` names a venue by. Fails when it is missing, or can't be a venue's.
     *
     * @return Success<non-empty-string>|Failure<Error>
     */
    public static function extIdIn(RequestFields $requestFields): Success|Failure
    {
        $extId = $requestFields->first('ext_id') ?? '';

        return match (true) {
            $extId === ''               => Failure::of(Error::of(
                code: ErrorCode::RequiredParameterMissing,
                placeholders: ['field' => 'ext_id'],
            )),
            self::mightBeExtId($extId)  => Success::of($extId),
            default                     => Failure::of(Error::of(
                code: ErrorCode::ParameterInvalidValue,
                placeholders: ['field' => 'ext_id'],
            )),
        };
    }

    /**
     * @phpstan-assert-if-true =non-empty-string $value
     */
    public static function mightBeExtId(string $value): bool
    {
        return strlen($value) === self::EXT_ID_LENGTH && ctype_alnum($value);
    }

    /**
     * @phpstan-assert-if-true =non-empty-string $value
     */
    public static function mightBeHumanUrl(string $value): bool
    {
        return preg_match('/^[a-zA-Z0-9-]+\z/', $value) === 1;
    }
}
