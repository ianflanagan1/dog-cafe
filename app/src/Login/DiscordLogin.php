<?php

declare(strict_types=1);

namespace App\Login;

use App\JsonApi\JsonApi;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Override;
use SensitiveParameter;

final readonly class DiscordLogin implements LoginProvider
{
    private const string USER_URL = 'https://discordapp.com/api/users/@me';

    public function __construct(
        private JsonApi $jsonApi,
        private AccessTokens $accessTokens,
    ) {
    }

    #[Override]
    public function account(#[SensitiveParameter] string $code, string $redirectUrl): Success|Failure
    {
        $forCodeResult = $this->accessTokens->forCode($code, $redirectUrl);

        if ($forCodeResult instanceof Failure) {
            return $forCodeResult;
        }

        $getAuthorizedResult = $this->jsonApi->getAuthorized(self::USER_URL, $forCodeResult->value);

        return $getAuthorizedResult instanceof Success
            ? ProviderAccount::fromDiscordUser($getAuthorizedResult->value)
            : Failure::of(LoginProviderError::NoAnswer);
    }
}
