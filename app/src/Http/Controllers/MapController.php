<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VenueType;
use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\View\ViewRenderer;
use App\Http\FormRequests\MapRequest;
use App\Http\FormRequests\SearchMapRequest;
use App\MapPoints\MapPointsService;
use App\Services\TownResolver;

/**
 * @phpstan-import-type MapValidated from MapRequest
 * @phpstan-import-type SearchMapValidated from SearchMapRequest
 */
final readonly class MapController extends Controller
{
    #[Get(path: '/map/:townStr')]
    /**
     * Render map page, starting centred on the resolved town.
     */
    public function map(MapRequest $mapRequest, ViewRenderer $viewRenderer, TownResolver $townResolver, string $townStr): Response
    {
        $town = $townResolver->resolve($townStr, $mapRequest->ip());

        /** @var MapValidated */
        $validated = $mapRequest->validate();

        $isType = fn (VenueType $venueType): bool => in_array($venueType, $validated['types'], strict: true);

        return $viewRenderer->render(
            status: 200,
            page: 'map',
            layoutParameters: [
                'search'    => true,
                'canonical' => '/map',
            ],
            headParameters: [
                'canonical' => '/map',
            ],
            bodyParameters: [
                'town'          => $town,
                'cafe'          => $isType(VenueType::Cafe),
                'restaurant'    => $isType(VenueType::Restaurant),
                'bar'           => $isType(VenueType::Bar),
                'open_now'      => $validated['open_now'],
            ],
        );
    }

    #[Get(path: '/api/v1/search-map')]
    /**
     * Return Venues (single and clustered points) for a given map rectangle and filters.
     */
    public function searchMap(SearchMapRequest $searchMapRequest, MapPointsService $mapPointsService): Response
    {
        /** @var SearchMapValidated */
        $validated = $searchMapRequest->validate();

        $points = $mapPointsService->get(
            $validated['lat1'],
            $validated['lat2'],
            $validated['lng1'],
            $validated['lng2'],
            $validated['types'],
            $validated['open_now'],
            $validated['zoom'],
        );

        return Response::json(200, [
            'points'    => $points,
            'timestamp' => $validated['timestamp'],
        ]);
    }
}
