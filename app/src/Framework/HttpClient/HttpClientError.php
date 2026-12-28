<?php

declare(strict_types=1);

namespace App\Framework\HttpClient;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why a request gave no JSON.
 */
enum HttpClientError implements ResultErrorInterface
{
    /** No response, or one whose status says it failed */
    case RequestFailed;

    /** A response that isn't a JSON array or object */
    case ResponseInvalid;
}
