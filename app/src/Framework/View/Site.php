<?php

declare(strict_types=1);

namespace App\Framework\View;

use App\Framework\Support\StandardTypes;
use App\Framework\Support\Url;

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
     * @param ?Url $userPictureUrl Null when nobody is logged in, or the user has no picture
     */
    public function document(Page $page, bool $loggedIn, ?Url $userPictureUrl, Html $html): Html;

    /**
     * @param PosInt $status
     */
    public function errorPage(int $status): Page;
}
