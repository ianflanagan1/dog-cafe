<?php

declare(strict_types=1);

namespace App\Framework\View;

use App\Framework\Session\LoginState;
use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;

/**
 * What the framework needs from the application's views: the layout around every page, and the page for an error.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
interface Site
{
    /**
     * The whole document, with the page inside the layout.
     *
     * @param ?SafeUrl $userPictureUrl Null when nobody is logged in, or the user has no picture
     */
    public function document(Page $page, LoginState $loginState, ?SafeUrl $userPictureUrl, SafeHtml $html): SafeHtml;

    /**
     * @param PosInt $status
     */
    public function errorPage(int $status): Page;
}
