<?php

declare(strict_types=1);

namespace App\Framework\View;

use App\Framework\Support\Url;

/**
 * One page's content, which ViewRenderer puts inside the site's layout.
 */
interface Page
{
    /**
     * The name of the page's stylesheet and script entries in the frontend build.
     *
     * @return non-empty-string
     */
    public function assetName(): string;

    /**
     * The path of the page's preferred URL.
     */
    public function canonical(): Url;

    /**
     * Whether the layout offers the town search.
     */
    public function hasSearch(): bool;

    /**
     * The page's own elements for `<head>`.
     */
    public function head(): Html;

    public function body(): Html;
}
