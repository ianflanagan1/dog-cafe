<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Http\Controller;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\View\ViewRenderer;
use App\Http\FormRequests\MapRequest;
use App\Http\FormRequests\SearchMapRequest;
use App\MapPoints\MapPointJson;
use App\MapPoints\MapPointsService;
use App\Services\TownResolver;
use App\Towns\TownCookie;
use App\Views\MapPage;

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
    public function map(Request $request, MapRequest $mapRequest, ViewRenderer $viewRenderer, TownResolver $townResolver, TownCookie $townCookie, string $townStr): Response
    {
        $rememberedTownId = $townCookie->townIdIn($request);
        $town = $townResolver->resolve(
            townStr: $townStr,
            rememberedTownId: $rememberedTownId,
            ip: $request->ip(),
        );

        /** @var MapValidated */
        $validated = $mapRequest->validate();

        $response = $viewRenderer->render(
            status: 200,
            page: new MapPage(
                town: $town,
                types: $validated['types'],
                openingFilter: $validated['open_now'],
            ),
        );

        return $town->id === $rememberedTownId
            ? $response
            : $response->withCookie($townCookie->holding($town));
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
            lat1: $validated['lat1'],
            lat2: $validated['lat2'],
            lng1: $validated['lng1'],
            lng2: $validated['lng2'],
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            zoom: $validated['zoom'],
        );

        return Response::json(
            status: 200,
            content: [
                'points'    => array_map(MapPointJson::encode(...), $points),
                'timestamp' => $validated['timestamp'],
            ],
        );
    }
}
