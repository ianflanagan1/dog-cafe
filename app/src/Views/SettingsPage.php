<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\View\Page;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Override;

final readonly class SettingsPage implements Page
{
    /**
     * @param non-empty-string $logoutFormToken
     * @param non-empty-string $deleteFormToken
     */
    public function __construct(
        private string $logoutFormToken,
        private string $deleteFormToken,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'settings';
    }

    #[Override]
    public function canonical(): SafeUrl
    {
        return SafeUrl::fromLiteral('/settings');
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
                <title>Settings</title>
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
                  <div class="header"></div>
                  <div id="holder">
                    <a href="/favs">Favourite Venues</a>
                    <div>
                      <form method="POST" action="/logout">
                        <input type="hidden" name="logout_form_token" value="{logoutFormToken}"/>
                        <button type="submit" aria-label="Logout" class="link-style">Logout</button>
                      </form>
                    </div>
                    <div>
                      <form id="delete-account-form" method="POST" action="/account">
                        <input type="hidden" name="delete_form_token" value="{deleteFormToken}"/>
                        <button type="submit" aria-label="Delete account" class="link-style">Delete Account</button>
                      </form>
                    </div>
                  </div>
                </div>
                HTML,
            values: [
                'logoutFormToken' => $this->logoutFormToken,
                'deleteFormToken' => $this->deleteFormToken,
            ],
        );
    }
}
