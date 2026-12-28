<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Errors\Error;
use App\Framework\Support\Url;
use App\Framework\View\Html;
use App\Framework\View\Page;
use Override;

final readonly class SuggestPage implements Page
{
    public const string PATH = '/suggest';

    /**
     * @param non-empty-string $formToken
     * @param string $suggestion What the form is prefilled with
     * @param list<Error> $errors
     */
    public function __construct(
        private string $formToken,
        private string $suggestion,
        private array $errors,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'suggest';
    }

    #[Override]
    public function canonical(): Url
    {
        return Url::from(self::PATH);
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
                <div class="header"></div>
                <div id=holder>
                    <p>Suggest a new feature, or report a bug</p>
                    <p class="error">{errors}</p>        <form action="" method="post">
                        <input type="hidden" name="form_token" value="{formToken}"/>
                        <textarea name="suggest" id="suggest">{suggestion}</textarea>
                        <div id="remaining"></div>
                        <input type="submit" value="Submit" id="submit" />
                    </form>
                </div>
            </div>
            HTML, [
            'errors'     => implode('', array_map(static fn (Error $error): string => $error->message . '. ', $this->errors)),
            'formToken'  => $this->formToken,
            'suggestion' => $this->suggestion,
        ]);
    }
}
