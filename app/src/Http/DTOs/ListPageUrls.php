<?php

declare(strict_types=1);

namespace App\Http\DTOs;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Routing\RouteNotFoundException;
use App\Framework\Support\BuiltUrl;
use App\Framework\Support\StandardTypes;
use App\Services\VenueRouteBuilderService;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;

/**
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 */
final readonly class ListPageUrls
{
    /**
     * Immutable value object representing the canonical, previous, and next page URLs for a paginated venue listing.
     */
    public function __construct(
        public SafeUrl $canonical,
        public ?SafeUrl $prevPageUrl,
        public ?SafeUrl $nextPageUrl,
    ) {
    }

    /**
     * @param non-empty-string $base
     * @param NonNegInt $totalPages
     * @param PosInt $page
     * @param list<VenueType> $types
     * @param ?non-empty-string $townNameUrl
     */
    public static function from(
        string $base,
        int $totalPages,
        int $page,
        array $types,
        OpeningFilter $openingFilter,
        ?string $townNameUrl,
    ): self {
        $canonical = VenueRouteBuilderService::build(
            $base,
            $totalPages,
            $page,
            $types,
            $openingFilter,
            $townNameUrl,
        );

        if ($canonical === null) {
            throw new RouteNotFoundException();
        }

        $prev = VenueRouteBuilderService::build(
            $base,
            $totalPages,
            $page - 1,
            $types,
            $openingFilter,
            $townNameUrl,
        );

        $next = VenueRouteBuilderService::build(
            $base,
            $totalPages,
            $page + 1,
            $types,
            $openingFilter,
            $townNameUrl,
        );

        return new self(
            BuiltUrl::of($canonical),
            $prev !== null ? BuiltUrl::of($prev) : null,
            $next !== null ? BuiltUrl::of($next) : null,
        );
    }
}
