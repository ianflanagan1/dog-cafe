<?php

declare(strict_types=1);

namespace App\Views;

use App\Enums\VenueType;
use App\Framework\View\Html;

/**
 * @phpstan-import-type VenueTypeCacheArray from VenueType
 */
final readonly class VenueTypeTags
{
    private function __construct()
    {
    }

    /**
     * @param VenueTypeCacheArray $types
     */
    public static function html(array $types): ?Html
    {
        if ($types === []) {
            return null;
        }

        $tags = array_map(static fn (array $type): Html => Html::fill('<div class="{class}">{name}</div>', [
            'class' => $type['css_class'],
            'name'  => $type['name'],
        ]), $types);

        return Html::fill(<<<'HTML'
            <div class="types-holder">
                {tags}
            </div>
            HTML, ['tags' => Html::concat($tags)]);
    }
}
