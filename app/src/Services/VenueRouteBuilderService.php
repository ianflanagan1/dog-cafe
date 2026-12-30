<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Constructs canonical and paginated venue list URLs with appropriate query string parameters.
 *
 * @phpstan-import-type NonNegInt from StandardTypes
 */
final class VenueRouteBuilderService
{
    /**
     * @param non-empty-string $base
     * @param NonNegInt $totalPages
     * @param NonNegInt $page Can be 0, when building for "last page" from Page 1.
     * @param ImmutableList<VenueType> $types
     * @param ?non-empty-string $town
     * @return ?non-empty-string
     */
    public static function build(string $base, int $totalPages, int $page, ImmutableList $types, OpeningFilter $openingFilter, ?string $town): ?string
    {
        $args = [];

        // Validate page
        if (
            $page < 1                                       // Page is not positive; Occurs when building for "last page" from Page 1
            || ($totalPages > 0 && $page > $totalPages)     // Results exist and Page exceeds total pages
            || ($totalPages < 1 && $page !== 1)             // No results and Page is not 1
        ) {
            return null;
        }

        // For URL brevity, Page should not be expressed for its default value (1)
        if ($page !== 1) {
            $args['page'] = $page;
        }

        if (!$types->isEmpty()) {
            $args['types'] = ImmutableList::join(
                list: $types->map(static fn (VenueType $type): string => strtolower($type->name)),
                separator: ',',
            );
        }

        if ($openingFilter === OpeningFilter::OpenNow) {
            $args['open_now'] = '';
        }

        $query = $args !== []
            ? '?' . urldecode(http_build_query($args))
            : '';

        $path = $town === null
            ? $base
            : $base . '/' . $town;

        return $path . $query;
    }
}
