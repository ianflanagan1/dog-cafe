<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\View\Page;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Override;

final readonly class SuggestSuccessPage implements Page
{
    #[Override]
    public function assetName(): string
    {
        return 'suggestSuccess';
    }

    #[Override]
    public function canonical(): SafeUrl
    {
        return SafeUrl::fromLiteral(SuggestPage::PATH);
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
                <title>Suggest a feature</title>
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
                    <div id="holder">
                        <div class="header"></div>
                        <h1>Thank you!</h1>
                    </div>
                </div>
                HTML,
            values: [],
        );
    }
}
