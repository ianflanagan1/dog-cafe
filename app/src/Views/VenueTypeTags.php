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
            static fn (array $type): SafeHtml => SafeHtml::fill(
                '<div class="{class}">{name}</div>',
                [
                    'class' => $type['css_class'],
                    'name'  => $type['name'],
                ],
            ),
            $types,
        );

        return SafeHtml::fill(
            <<<'HTML'
                <div class="types-holder">
                    {tags}
                </div>
                HTML,
            ['tags' => SafeHtml::concat($tags)],
        );
    }
}
