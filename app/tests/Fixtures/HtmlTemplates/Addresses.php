<?php

declare(strict_types=1);

namespace Tests\Fixtures\HtmlTemplates;

use App\Framework\View\Html;

final readonly class Addresses
{
    public function addresses(string $text, ?string $maybe, Html $html): void
    {
        Html::fill('<a href="{x}">', ['x' => $text]);
        Html::fill("<a HREF = '{x}'>", ['x' => $maybe]);
        Html::fill('<img src="{x}.jpg"/>', ['x' => $text]);
        Html::fill('<form action="{x}">', ['x' => $html]);
        Html::fill('<a href="/{x}">', ['x' => $text]);
        Html::fill('<a href="//{x}">', ['x' => $text]);
        Html::fill('<a href="https://{x}/">', ['x' => $text]);
        Html::fill('<a href="https://dog.example{x}">', ['x' => $text]);
        Html::fill('<a href="javascript:{x}">', ['x' => $text]);
        Html::fill(' href="{x}"', ['x' => $text]);
    }
}
