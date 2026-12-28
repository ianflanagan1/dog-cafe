<?php

declare(strict_types=1);

namespace Tests\Fixtures\HtmlTemplates;

use App\Framework\Support\Url;
use App\Framework\View\Html;

final readonly class Positions
{
    public function positions(string $text, ?string $maybe, string|Html $either, Html $html, Url $url): void
    {
        Html::fill('<a class={x}>', ['x' => $text]);
        Html::fill('<a class=big-{x}>', ['x' => $html]);
        Html::fill('<input {x}/>', ['x' => $text]);
        Html::fill('<input {x}/>', ['x' => $either]);
        Html::fill('<div{x}>', ['x' => $maybe]);
        Html::fill('<{x}>', ['x' => $text]);
        Html::fill('<a data-{x}="1">', ['x' => $text]);
        Html::fill('<script>f({x})</script>', ['x' => $text]);
        Html::fill('<script type="module">f("{x}")</script>', ['x' => $html]);
        Html::fill('<STYLE>{x}</STYLE>', ['x' => $text]);
        Html::fill('<a onclick="f(\'{x}\')">', ['x' => $text]);
        Html::fill('<a style="color: {x}">', ['x' => $text]);
        Html::fill('<iframe srcdoc="{x}"></iframe>', ['x' => $html]);
        Html::fill('<b title="{x}">', ['x' => $html]);
        Html::fill('<a href="/venue/{x}">', ['x' => $html]);
        Html::fill('<p>a < b</p><!-- > --><a title=">" class={x}>', ['x' => $text]);
        Html::fill(' class={x}', ['x' => $text]);
        Html::fill(' title="{x}"', ['x' => $html]);
    }
}
