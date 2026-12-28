<?php

declare(strict_types=1);

namespace Tests\Fixtures\HtmlTemplates;

use App\Framework\Support\Url;
use App\Framework\View\Html;

final readonly class Allowed
{
    private const string END = '</b>';

    public function text(string $text, ?string $maybe, string|Html $either, Html $html, Url $url): void
    {
        Html::fill('<b title="{t}">{name}</b>', ['t' => $text, 'name' => $html]);
        Html::fill('{a} {b} {c}', ['a' => $maybe, 'b' => $either, 'c' => $url]);
        Html::fill('{x} {x}', ['x' => $text]);
        Html::fill('<title>{x}</title><textarea>{x}</textarea><!-- {x} -->', ['x' => $text]);
        Html::fill('<b>' . '{x}' . self::END . "\n" . <<<'HTML'
            <i>{x}</i>
            HTML, ['x' => $text]);
        Html::fill($text === '' ? '<b>{x}</b>' : '<i>{x}</i>', ['x' => $text]);
        Html::fill('a < b, {x} <3', ['x' => $text]);
        Html::fill('<div><b>{x}', ['x' => $text]);
        Html::fill('page={x}', ['x' => $text]);
        Html::concat([$html]);
    }

    public function tags(string $text, ?Html $html, int $number, ?float $decimal): void
    {
        Html::fill('<input type="checkbox" {checked}/>', ['checked' => $html]);
        Html::fill('<div{class}>', ['class' => $html]);
        Html::fill('checked ', []);
        Html::fill(' class="{class}"', ['class' => $text]);
        Html::fill('<p>x="{x}"</p>', ['x' => $html]);
        Html::fill('<td colspan={n} style="width: {n}%"><h{n}>', ['n' => $number]);
        Html::fill('<script>f({n}, {d})</script><b>{x}</b>', ['n' => $number, 'd' => $decimal, 'x' => $text]);
        Html::fill("<a data-x='{x}' title = \"{x}\" disabled class=big>{x}</a>", ['x' => $text]);
    }

    public function addresses(string $text, Url $url, ?Url $maybe): void
    {
        Html::fill('<a href="{url}"><img src="{maybe}"/></a>', ['url' => $url, 'maybe' => $maybe]);
        Html::fill('<a href="{url}#{x}">', ['url' => $url, 'x' => $text]);
        Html::fill('<a href="/venue/{x}">', ['x' => $text]);
        Html::fill('<a href="/login?location={x}">', ['x' => $text]);
        Html::fill('<a href="?page={x}">', ['x' => $text]);
        Html::fill('<a href="https://dog.example/{x}">', ['x' => $text]);
        Html::fill('<a href="mailto:{x}">', ['x' => $text]);
        Html::fill('<script type="module" src="{url}"></script>', ['url' => $url]);
    }
}
