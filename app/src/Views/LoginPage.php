<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\View\Page;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Override;

final readonly class LoginPage implements Page
{
    public function __construct(
        private SafeUrl $urlGoogle,
        private SafeUrl $urlDiscord,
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
                'urlGoogle'  => $this->urlGoogle,
                'urlDiscord' => $this->urlDiscord,
            ],
        );
    }
}
