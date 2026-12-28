<?php

declare(strict_types=1);

namespace Tests\Fixtures\HtmlTemplates;

use App\Framework\View\Html;

final readonly class Callables
{
    public function callables(): void
    {
        array_map(Html::fill(...), ['<b></b>'], [[]]);
        Html::concat(array_map(static fn (string $x): Html => Html::fill('<b>{x}</b>', ['x' => $x]), ['a']));
        Html::concat(...);
    }
}
