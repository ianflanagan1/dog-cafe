<?php

declare(strict_types=1);

namespace App\Views;

use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtmlAttributes;

final readonly class CheckedAttribute
{
    private function __construct()
    {
    }

    /**
     * The attribute that ticks a checkbox, followed by a space.
     */
    public static function html(bool $isChecked): ?SafeHtmlAttributes
    {
        return $isChecked ? SafeHtmlAttributes::fill(template: 'checked ', values: []) : null;
    }
}
