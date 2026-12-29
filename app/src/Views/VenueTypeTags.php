<?php

declare(strict_types=1);

namespace App\Views;

use App\Enums\VenueType;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;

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
    public static function html(array $types): ?SafeHtml
    {
        if ($types === []) {
            return null;
        }

        $tags = array_map(
            callback: static fn (array $type): SafeHtml => SafeHtml::fill(
                template: '<div class="{class}">{name}</div>',
                values: [
                    'class' => $type['css_class'],
                    'name'  => $type['name'],
                ],
            ),
            array: $types,
        );

        return SafeHtml::fill(
            template: <<<'HTML'
                <div class="types-holder">
                    {tags}
                </div>
                HTML,
            values: ['tags' => SafeHtml::concat($tags)],
        );
    }
}
