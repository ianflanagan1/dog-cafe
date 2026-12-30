<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Support\Str;
use App\Framework\View\ViewRenderer;
use App\Http\ApiResponse;
use App\Http\DTOs\ListPageUrls;
use App\Http\ErrorResponses;
use App\Input\InputNumber;
use App\Services\ListVenuePageService;
use App\Services\TownResolver;
use App\Towns\Town;
use App\Towns\TownCookie;
use App\Towns\TownDirectory;
use App\Venues\ListedVenueJson;
use App\Venues\ListQuery;
use App\Venues\VenueListPage;
use App\Views\ListPage;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;

final readonly class ListController
{
    private const int PAGE_SIZE = 20;

    private const string HTML_ROUTE = '/list';

    public function __construct(
        private ViewRenderer $viewRenderer,
        private ErrorResponses $errorResponses,
        private TownResolver $townResolver,
        private TownCookie $townCookie,
        private TownDirectory $townDirectory,
        private ListVenuePageService $listVenuePageService,
    ) {
    }

    /**
     * Render a page showing a list of Venues in a particular town according to specified filters.
     */
    public function listHtml(WebRequest $webRequest, string $townStr): WebResponse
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

        $listQuery = ListQuery::in($webRequest->query());
        $venueListPage = $this->page($town, $listQuery);

        // Generate "current", "next", and "prev" URLs for pagination
        $listPageUrls = ListPageUrls::from(
            base: self::HTML_ROUTE,
            totalPages: $venueListPage->totalPages,
            page: $listQuery->page,
            types: $listQuery->venueFilters->types,
            openingFilter: $listQuery->venueFilters->openingFilter,
            townNameUrl: $town->nameUrl,
        );

        if (!$listPageUrls instanceof ListPageUrls) {
            return $this->errorResponses->notFound($webRequest);
        }

        $webResponse = $this->viewRenderer->render(
            responseStatus: ResponseStatus::Ok,
            page: new ListPage(
                town: $town,
                page: $listQuery->page,
                totalPages: $venueListPage->totalPages,
                listPageUrls: $listPageUrls,
                venues: $venueListPage->venues,
                types: $listQuery->venueFilters->types,
                openingFilter: $listQuery->venueFilters->openingFilter,
            ),
        );

        return $town->id === $rememberedTownId
            ? $webResponse
            : $webResponse->withCookie($this->townCookie->holding($town));
    }

    /**
     * Return list of Venues for lazy-loading the Venues list page.
     */
    public function listJson(WebRequest $webRequest, string $townStr): WebResponse
    {
        $town = $townStr === ''
            ? null
            : $this->townDirectory->findByNameUrlLower($townStr);

        if (!$town instanceof Town) {
            return $this->errorResponses->notFound($webRequest);
        }

        $requestFields = $webRequest->query();
        $venueListPage = $this->page($town, ListQuery::in($requestFields));

        return ApiResponse::of(
            responseStatus: ResponseStatus::Ok,
            content: [
                'items'         => $venueListPage->venues->map(ListedVenueJson::encode(...))->items,
                'totalPages'    => $venueListPage->totalPages,
                'timestamp'     => InputNumber::whole($requestFields->first('timestamp') ?? ''),
            ],
        );
    }

    private function page(Town $town, ListQuery $listQuery): VenueListPage
    {
        return $this->listVenuePageService->get(
            townId: $town->id,
            page: $listQuery->page,
            pageSize: self::PAGE_SIZE,
            types: $listQuery->venueFilters->types,
            openingFilter: $listQuery->venueFilters->openingFilter,
            venueOrderBy: $listQuery->venueOrderBy,
        );
    }
}
