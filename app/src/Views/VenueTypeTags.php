<?php

declare(strict_types=1);

namespace App\Views;

use App\Enums\VenueType;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpValueCollections\ImmutableList;

final readonly class VenueTypeTags
{
    private function __construct()
    {
    }

    /**
     * @param ImmutableList<VenueType> $types
     */
    public static function html(ImmutableList $types): ?SafeHtml
    {
        if ($types->isEmpty()) {
            return null;
        }

        $tags = $types->map(static fn (VenueType $venueType): SafeHtml => SafeHtml::fill(
            template: '<div class="{class}">{name}</div>',
            values: [
                'class' => $venueType->cssClass(),
                'name'  => $venueType->name,
            ],
        ));

        return SafeHtml::fill(
            template: <<<'HTML'
                <div class="types-holder">
                    {tags}
                </div>
                HTML,
            values: ['tags' => SafeHtml::concat($tags->items)],
        );
    }
}
