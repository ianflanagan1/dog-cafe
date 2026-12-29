<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Support\BuiltUrl;
use App\Framework\Support\StandardTypes;
use App\Framework\View\Page;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Override;

/**
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class ErrorPage implements Page
{
    /**
     * @param PosInt $status
     */
    public function __construct(
        private int $status,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'error';
    }

    #[Override]
    public function canonical(): SafeUrl
    {
        return BuiltUrl::of('/' . $this->status);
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
                    <title>{status}</title>
                    <link rel="canonical" href="{canonical}" />
                HTML,
            values: [
                'status'    => $this->status,
                'canonical' => $this->canonical(),
            ],
        );
    }

    #[Override]
    public function body(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <div class="header"></div>
                <div id="holder">
                    <div>{status}</div>
                </div>
                HTML,
            values: [
                'status' => $this->status,
            ],
        );
    }
}
