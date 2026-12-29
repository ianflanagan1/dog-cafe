<?php

declare(strict_types=1);

namespace App\Login;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why a provider named no account.
 */
enum LoginProviderError: string implements ResultErrorInterface
{
    /** The person came back without a code, as when they cancel */
    case NoCode = 'no-code';

    /** The provider gave no usable answer, as when it doesn't accept the code */
    case NoAnswer = 'no-answer';

    case NoAccessToken = 'no-access-token';

    case NoId = 'no-id';

    case NoEmail = 'no-email';

    /** The provider doesn't say that the email address is the person's own, so it may be someone else's */
    case EmailNotVerified = 'email-not-verified';
}
