<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Errors\NotFoundException;
use App\Framework\Http\Controller;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\View\ViewRenderer;
use App\Http\DTOs\ListPageUrls;
use App\Http\FormRequests\ListRequest;
use App\Services\ListVenuePageService;
use App\Services\TownResolver;
use App\Towns\Town;
use App\Towns\TownCookie;
use App\Towns\TownDirectory;
use App\Venues\ListedVenueJson;
use App\Views\ListPage;

/**
 * @phpstan-import-type ListValidated from ListRequest
 */
final readonly class ListController extends Controller
{
    public const int PAGE_SIZE = 20;

    private const string HTML_ROUTE = '/list';

    private const string API_ROUTE = '/api/v1/search-list';

    #[Get(path: '/:townStr')]
    #[Get(path: self::HTML_ROUTE . '/:townStr')]
    /**
     * Render a page showing a list of Venues in a particular town according to specified filters.
     */
    public function listHtml(
        Request $request,
        ListRequest $listRequest,
        ViewRenderer $viewRenderer,
        TownResolver $townResolver,
        TownCookie $townCookie,
        ListVenuePageService $listVenuePageService,
        string $townStr,
    ): Response {
        $rememberedTownId = $townCookie->townIdIn($request);
        $town = $townResolver->resolve(
            townStr: $townStr,
            rememberedTownId: $rememberedTownId,
            ip: $request->ip(),
        );

        /** @var ListValidated */
        $validated = $listRequest->validate();

        $venueListPage = $listVenuePageService->get(
            townId: $town->id,
            page: $validated['page'],
            pageSize: self::PAGE_SIZE,
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            venueOrderBy: $validated['order_by'],
        );

        // Generate "current", "next", and "prev" URLs for pagination
        $listPageUrls = ListPageUrls::from(
            base: self::HTML_ROUTE,
            totalPages: $venueListPage->totalPages,
            page: $validated['page'],
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            townNameUrl: $town->nameUrl,
        );

        $response = $viewRenderer->render(
            status: 200,
            page: new ListPage(
                town: $town,
                page: $validated['page'],
                totalPages: $venueListPage->totalPages,
                listPageUrls: $listPageUrls,
                venues: $venueListPage->venues,
                types: $validated['types'],
                openingFilter: $validated['open_now'],
            ),
        );

        return $town->id === $rememberedTownId
            ? $response
            : $response->withCookie($townCookie->holding($town));
    }

    #[Get(path: self::API_ROUTE . '/:townStr')]
    /**
     * Return list of Venues for lazy-loading the Venues list page.
     */
    public function listJson(ListRequest $listRequest, TownDirectory $townDirectory, ListVenuePageService $listVenuePageService, string $townStr): Response
    {
        $town = $townStr === ''
            ? null
            : $townDirectory->findByNameUrlLower($townStr);

        if (!$town instanceof Town) {
            throw new NotFoundException();
        }

        /** @var ListValidated */
        $validated = $listRequest->validate();

        $venueListPage = $listVenuePageService->get(
            townId: $town->id,
            page: $validated['page'],
            pageSize: self::PAGE_SIZE,
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            venueOrderBy: $validated['order_by'],
        );

        return Response::json(
            status: 200,
            content: [
                'items'         => array_map(ListedVenueJson::encode(...), $venueListPage->venues),
                'totalPages'    => $venueListPage->totalPages,
                'timestamp'     => $validated['timestamp'],
            ],
        );
    }
}
