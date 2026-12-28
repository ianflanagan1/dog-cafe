<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Support\Url;
use App\Framework\View\Html;
use App\Framework\View\Page;
use Override;

final readonly class SuggestSuccessPage implements Page
{
    #[Override]
    public function assetName(): string
    {
        return 'suggestSuccess';
    }

    #[Override]
    public function canonical(): Url
    {
        return Url::from(SuggestPage::PATH);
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
            <title>Suggest a feature</title>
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
                <div id="holder">
                    <div class="header"></div>
                    <h1>Thank you!</h1>
                </div>
            </div>
            HTML, []);
    }
}
