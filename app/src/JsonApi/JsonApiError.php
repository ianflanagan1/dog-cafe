<?php

declare(strict_types=1);

namespace App\JsonApi;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why a request gave no JSON.
 */
enum JsonApiError implements ResultErrorInterface
{
    /** The address isn't an HTTP one, or a header holds a character that no header may */
    case RequestInvalid;

    /** No response came back */
    case NoResponse;

    /** The response's status isn't one of success */
    case Refused;

    /** The response isn't a JSON array or object */
    case NotJson;
}
