<?php

declare(strict_types=1);

namespace App\Views;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtmlAttributes;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * The attribute that ticks a filter's checkbox, followed by a space, or null where the filter isn't chosen.
 */
final readonly class CheckedAttribute
{
    private function __construct()
    {
    }

    /**
     * @param ImmutableList<VenueType> $chosen
     */
    public static function ofType(VenueType $venueType, ImmutableList $chosen): ?SafeHtmlAttributes
    {
        return $chosen->some(static fn (VenueType $type): bool => $type === $venueType)
            ? self::checked()
            : null;
    }

    public static function ofOpenNow(OpeningFilter $openingFilter): ?SafeHtmlAttributes
    {
        return match ($openingFilter) {
            OpeningFilter::OpenNow => self::checked(),
            OpeningFilter::AnyTime => null,
        };
    }

    private static function checked(): SafeHtmlAttributes
    {
        return SafeHtmlAttributes::fill(template: 'checked ', values: []);
    }
}
