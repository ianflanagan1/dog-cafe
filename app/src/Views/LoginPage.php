<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\View\Html;
use App\Framework\View\Page;
use Override;

final readonly class LoginPage implements Page
{
    /**
     * @param non-empty-string $urlGoogle
     * @param non-empty-string $urlDiscord
     */
    public function __construct(
        private string $urlGoogle,
        private string $urlDiscord,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'login';
    }

    #[Override]
    public function canonical(): string
    {
        return '/login';
    }

    #[Override]
    public function hasSearch(): bool
    {
        return false;
    }

    #[Override]
    public function head(): Html
    {
        return Html::fill(<<<'HTML'
            <title>Login</title>
                <link rel="canonical" href="{canonical}" />
            HTML, [
            'canonical' => $this->canonical(),
        ]);
    }

    #[Override]
    public function body(): Html
    {
        return Html::fill(<<<'HTML'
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
            HTML, [
            'urlGoogle'  => $this->urlGoogle,
            'urlDiscord' => $this->urlDiscord,
        ]);
    }
}
