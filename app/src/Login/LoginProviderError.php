<?php

declare(strict_types=1);

namespace App\Login;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why a provider named no account.
 */
enum LoginProviderError implements ResultErrorInterface
{
    /** The provider gave no usable answer, as when it doesn't accept the code */
    case NoAnswer;

    case NoAccessToken;

    case NoId;

    case NoEmail;
}
