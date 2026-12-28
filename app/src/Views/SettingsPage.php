<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Support\Url;
use App\Framework\View\Html;
use App\Framework\View\Page;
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
    public function canonical(): Url
    {
        return Url::from('/settings');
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
            <title>Settings</title>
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
            HTML, [
            'logoutFormToken' => $this->logoutFormToken,
            'deleteFormToken' => $this->deleteFormToken,
        ]);
    }
}
