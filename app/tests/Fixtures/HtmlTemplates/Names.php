<?php

declare(strict_types=1);

namespace Tests\Fixtures\HtmlTemplates;

use App\Framework\View\Html;

final readonly class Names
{
    /**
     * @param literal-string $template
     * @param array<non-empty-string, string> $values
     * @param array{name?: string} $optional
     */
    public function names(string $text, string $template, array $values, array $optional, bool $isBold): void
    {
        Html::fill('<b>{name}</b>', ['nmae' => $text]);
        Html::fill('<b>{name}</b>', []);
        Html::fill('<b></b>', ['name' => $text]);
        Html::fill('<b>{first_name}</b>', ['first_name' => $text]);
        Html::fill('<b>{name}</b>', $optional);
        Html::fill($isBold ? '<b>{name}</b>' : '<i>{title}</i>', ['name' => $text]);
        Html::fill(template: '<b>{title}{name}</b>', values: ['title' => $text]);
        Html::fill($template, ['name' => $text]);
        Html::fill('<b>{name}</b>', $values);
    }
}
