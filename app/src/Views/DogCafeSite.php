<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Session\LoginState;
use App\Framework\View\Page;
use App\Framework\View\Site;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Override;

final readonly class DogCafeSite implements Site
{
    #[Override]
    public function document(Page $page, LoginState $loginState, ?SafeUrl $userPictureUrl, SafeHtml $html): SafeHtml
    {
        $loginLink = SafeHtml::fill(
            template: '<a href="/login?location={location}">Login</a>',
            values: ['location' => urlencode($page->canonical()->address)],
        );

        return SafeHtml::fill(
            template: <<<'HTML'
                <!DOCTYPE html>
                <html lang="en">
                  <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <meta http-equiv="X-UA-Compatible" content="ie=edge">
                {head}
                {assetTags}    <link rel="icon" href="/favicon.ico" type="image/x-icon">
                    <!--<meta name="google-site-verification" content="OIKZIPdivZvzsmxLwlVDzTZ3OMxhnav0OjRxksHD12M" />-->
                  </head>
                  <body>
                    <nav id="desktopNav">
                      <a href="/">
                        <img src="/images/core/dog.svg" />
                      </a>
                      {searchButtonDesktop}      <div class="stretch"></div>
                      <a href="/list">List</a>
                      <a href="/map">Map</a>
                      <a href="/suggest">Suggest</a>
                      {accountLinkDesktop}    </nav>
                    <nav id="mobileNav">
                      <a href="/">
                        <img src="/images/core/dog.svg" />
                      </a>
                      {searchButtonMobile}      <button id="dropdownMenuButton">☰</button>
                    </nav>
                    <div id="dropdown">
                      <div>
                        <span id="dropdownClose" class="close">✕</span>
                      </div>
                      <a href="/list">List</a>
                      <a href="/map">Map</a>
                      <a href="/suggest">Suggest a Feature</a>
                      <div class="stretch"></div>
                      {accountLinkDropdown}    </div>
                    {searchPanel}{body}
                  </body>
                </html>
                HTML,
            values: [
                'head'                => $page->head(),
                'assetTags'           => $html,
                'searchButtonDesktop' => $page->hasSearch() ? $this->searchButtonDesktop() : null,
                'accountLinkDesktop'  => $loginState === LoginState::LoggedIn ? $this->accountLinkWithPicture(
                    $userPictureUrl,
                ) : $loginLink,
                'searchButtonMobile'  => $page->hasSearch() ? $this->searchButtonMobile() : SafeHtml::fill(
                    template: '<div class="stretch"></div>',
                    values: [],
                ),
                'accountLinkDropdown' => $loginState === LoginState::LoggedIn ? SafeHtml::fill(
                    template: '<a href="/settings">Account</a>',
                    values: [],
                ) : $loginLink,
                'searchPanel'         => $page->hasSearch() ? $this->searchPanel() : null,
                'body'                => $page->body(),
            ],
        );
    }

    #[Override]
    public function errorPage(int $status): Page
    {
        return new ErrorPage($status);
    }

    private function accountLinkWithPicture(?SafeUrl $userPictureUrl): SafeHtml
    {
        return SafeHtml::fill(
            template: '<a href="/settings"><img id="profile" src="{url}" />Account</a>',
            values: [
                'url' => $userPictureUrl ?? SafeUrl::fromLiteral('/images/core/user.svg'),
            ],
        );
    }

    private function searchButtonDesktop(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <div id="searchButtonDesktop">
                            <input type="text" placeholder="Search town" />
                          </div>
                HTML,
            values: [],
        );
    }

    private function searchButtonMobile(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <div id="searchButtonMobile">
                            <input type="text" placeholder="Search town" />
                          </div>
                HTML,
            values: [],
        );
    }

    private function searchPanel(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <div id="search">
                        <div>
                          <div id="closeSearchButton" class="mobile-only">
                            <span class="close">✕</span>
                          </div>
                          <input id="searchInput" type="text" placeholder="Search town" />
                        </div>
                        <!--<div id="searchNearby">Nearby</div>-->
                        <div id="searchResults"></div>
                      </div>
                      <div id="searchCover"></div>
                HTML,
            values: [],
        );
    }
}
