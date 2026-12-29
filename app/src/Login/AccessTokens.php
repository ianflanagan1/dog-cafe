<?php

declare(strict_types=1);

namespace App\Login;

use App\JsonApi\JsonApi;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use SensitiveParameter;

/**
 * Exchanges the code that a provider sends a person back with for a token to read their account with, as OAuth 2 has it.
 */
final readonly class AccessTokens
{
    /**
     * @param non-empty-string $tokenUrl
     * @param non-empty-string $clientId
     * @param non-empty-string $clientSecret
     */
    public function __construct(
        private JsonApi $jsonApi,
        private string $tokenUrl,
        private string $clientId,
        #[SensitiveParameter] private string $clientSecret,
    ) {
    }

    /**
     * @param non-empty-string $code
     * @param non-empty-string $redirectUrl
     * @return Success<non-empty-string>|Failure<LoginProviderError>
     */
    public function forCode(#[SensitiveParameter] string $code, string $redirectUrl): Success|Failure
    {
        $result = $this->jsonApi->postForm(
            url: $this->tokenUrl,
            form: [
                'code'          => $code,
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => $redirectUrl,
            ],
        );

        if ($result instanceof Failure) {
            return Failure::of(LoginProviderError::NoAnswer);
        }

        $accessToken = $result->value['access_token'] ?? null;

        return is_string($accessToken) && $accessToken !== ''
            ? Success::of($accessToken)
            : Failure::of(LoginProviderError::NoAccessToken);
    }
}
