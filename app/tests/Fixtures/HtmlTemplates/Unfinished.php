<?php

declare(strict_types=1);

namespace Tests\Fixtures\HtmlTemplates;

use App\Framework\View\Html;

final readonly class Unfinished
{
    public function unfinished(): void
    {
        Html::fill('<a href="', []);
        Html::fill('<a ', []);
        Html::fill('<script>', []);
        Html::fill('<!-- ', []);
        Html::fill(' class="a">', []);
    }
}
