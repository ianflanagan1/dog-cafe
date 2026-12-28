<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Support\StandardTypes;
use App\Framework\Support\Url;
use App\Framework\View\Html;
use App\Framework\View\Page;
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
    public function canonical(): Url
    {
        return Url::from('/' . $this->status);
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
                <title>{status}</title>
                <link rel="canonical" href="{canonical}" />
            HTML, [
            'status'    => $this->status,
            'canonical' => $this->canonical(),
        ]);
    }

    #[Override]
    public function body(): Html
    {
        return Html::fill(<<<'HTML'
            <div class="header"></div>
            <div id="holder">
                <div>{status}</div>
            </div>
            HTML, [
            'status' => $this->status,
        ]);
    }
}
