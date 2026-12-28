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
        $accessToken = $this->accessTokens->forCode($code, $redirectUrl);

        if ($accessToken instanceof Failure) {
            return $accessToken;
        }

        $user = $this->jsonApi->getAuthorized(self::USER_URL, $accessToken->value);

        return $user instanceof Success
            ? ProviderAccount::fromDiscordUser($user->value)
            : Failure::of(LoginProviderError::NoAnswer);
    }
}
