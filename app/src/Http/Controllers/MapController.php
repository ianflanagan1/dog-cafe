<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Support\Str;
use App\Framework\View\ViewRenderer;
use App\Http\ApiResponse;
use App\Http\ErrorResponses;
use App\Input\InputNumber;
use App\MapPoints\MapPointJson;
use App\MapPoints\MapPointsService;
use App\MapPoints\MapQuery;
use App\Services\TownResolver;
use App\Towns\Town;
use App\Towns\TownCookie;
use App\Venues\VenueFilters;
use App\Views\MapPage;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpResultType\Failure;

final readonly class MapController
{
    public function __construct(
        private ViewRenderer $viewRenderer,
        private ErrorResponses $errorResponses,
        private TownResolver $townResolver,
        private TownCookie $townCookie,
        private MapPointsService $mapPointsService,
    ) {
    }

    /**
     * Render map page, starting centred on the resolved town.
     */
    public function map(WebRequest $webRequest, string $townStr): WebResponse
    {
        $rememberedTownId = $this->townCookie->townIdIn($webRequest);
        $town = $this->townResolver->resolve(
            townStr: $townStr,
            rememberedTownId: $rememberedTownId,
            ip: Str::nullIfEmpty($webRequest->peerAddress),
        );

        if (!$town instanceof Town) {
            return $this->errorResponses->notFound($webRequest);
        }

        $venueFilters = VenueFilters::in($webRequest->query());
        $webResponse = $this->viewRenderer->render(
            responseStatus: ResponseStatus::Ok,
            page: new MapPage(
                town: $town,
                types: $venueFilters->types,
                openingFilter: $venueFilters->openingFilter,
            ),
        );

        return $town->id === $rememberedTownId
            ? $webResponse
            : $webResponse->withCookie($this->townCookie->holding($town));
    }

    /**
     * Return Venues (single and clustered points) for a given map rectangle and filters.
     */
    public function searchMap(WebRequest $webRequest): WebResponse
    {
        $requestFields = $webRequest->query();
        $result = MapQuery::parse($requestFields);

        if ($result instanceof Failure) {
            return $this->errorResponses->invalidInput($webRequest, $result->error);
        }

        $mapQuery = $result->value;
        $points = $this->mapPointsService->get(
            lat1: $mapQuery->lat1,
            lat2: $mapQuery->lat2,
            lng1: $mapQuery->lng1,
            lng2: $mapQuery->lng2,
            types: $mapQuery->venueFilters->types,
            openingFilter: $mapQuery->venueFilters->openingFilter,
            zoom: $mapQuery->zoom,
        );

        return ApiResponse::of(
            responseStatus: ResponseStatus::Ok,
            content: [
                'points'    => $points->map(MapPointJson::encode(...))->items,
                'timestamp' => InputNumber::whole($requestFields->first('timestamp') ?? ''),
            ],
        );
    }
}
