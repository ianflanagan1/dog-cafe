<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Login\LoginProvider;
use App\Login\LoginProviderError;
use App\Login\ProviderAccount;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Override;
use SensitiveParameter;

/**
 * A LoginProvider that knows one code, and names the same account for it each time
 */
final readonly class FakeLoginProvider implements LoginProvider
{
    /**
     * @param Success<ProviderAccount>|Failure<LoginProviderError> $answer
     */
    public function __construct(
        private string $code,
        private string $redirectUrl,
        private Success|Failure $answer,
    ) {
    }

    #[Override]
    public function account(#[SensitiveParameter] string $code, string $redirectUrl): Success|Failure
    {
        return $code === $this->code && $redirectUrl === $this->redirectUrl
            ? $this->answer
            : Failure::of(LoginProviderError::NoAnswer);
    }
}
