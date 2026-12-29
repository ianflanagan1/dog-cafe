<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\View\Page;
use App\Login\LoginProviderError;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Override;

final readonly class LoginPage implements Page
{
    /**
     * @param ?LoginProviderError $loginProviderError Why the login just tried failed, if one did
     */
    public function __construct(
        private SafeUrl $urlGoogle,
        private SafeUrl $urlDiscord,
        private ?LoginProviderError $loginProviderError,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'login';
    }

    #[Override]
    public function canonical(): SafeUrl
    {
        return SafeUrl::fromLiteral('/login');
    }

    #[Override]
    public function hasSearch(): bool
    {
        return false;
    }

    #[Override]
    public function head(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <title>Login</title>
                    <link rel="canonical" href="{canonical}" />
                HTML,
            values: [
                'canonical' => $this->canonical(),
            ],
        );
    }

    #[Override]
    public function body(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <div id="page">
                    <div id="thirdParty">
                        {failure}
                        <a id="google" href="{urlGoogle}">
                            <div>
                                <img src="/images/core/google.svg" />
                            </div>
                            <div>Sign in with Google</div>
                        </a>
                        <a id="discord" href="{urlDiscord}">
                            <div>
                                <img src="/images/core/discord.svg" />
                            </div>
                            <div>Sign in with Discord</div>
                        </a>
                    </div>
                </div>
                HTML,
            values: [
                'failure'    => $this->failure(),
                'urlGoogle'  => $this->urlGoogle,
                'urlDiscord' => $this->urlDiscord,
            ],
        );
    }

    /**
     * What the person can do about it.
     */
    private static function message(LoginProviderError $loginProviderError): string
    {
        return match ($loginProviderError) {
            LoginProviderError::NoCode => 'Your sign-in wasn’t finished. Choose an account to try again.',
            LoginProviderError::NoAnswer,
            LoginProviderError::NoAccessToken,
            LoginProviderError::NoId => 'We couldn’t confirm your account with the provider you chose. Try again in a few minutes.',
            LoginProviderError::NoEmail => 'The account you chose has no email address, which we need to sign you in. Add one to it, or choose another account.',
            LoginProviderError::EmailNotVerified => 'The email address of the account you chose isn’t verified. Verify it with that provider, then try again.',
        };
    }

    private function failure(): SafeHtml
    {
        return $this->loginProviderError instanceof LoginProviderError
            ? SafeHtml::fill(
                template: '<p class="error" role="alert">{message}</p>',
                values: ['message' => self::message($this->loginProviderError)],
            )
            : SafeHtml::concat([]);
    }
}
