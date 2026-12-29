<?php

declare(strict_types=1);

namespace App\Login;

use App\JsonApi\JsonApi;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Override;
use SensitiveParameter;

final readonly class GoogleLogin implements LoginProvider
{
    private const string USER_URL = 'https://www.googleapis.com/oauth2/v2/userinfo';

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
            ? ProviderAccount::fromGoogleUser($getAuthorizedResult->value)
            : Failure::of(LoginProviderError::NoAnswer);
    }
}
