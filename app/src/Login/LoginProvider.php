<?php

declare(strict_types=1);

namespace App\Login;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use SensitiveParameter;

/**
 * A site whose accounts people log in with.
 */
interface LoginProvider
{
    /**
     * The account of the person whom the provider sent back with the code. Fails when the provider doesn't accept the code,
     * or doesn't say whose it is.
     *
     * @param non-empty-string $code
     * @param non-empty-string $redirectUrl Where the provider sent the person back to
     * @return Success<ProviderAccount>|Failure<LoginProviderError>
     */
    public function account(#[SensitiveParameter] string $code, string $redirectUrl): Success|Failure;
}
