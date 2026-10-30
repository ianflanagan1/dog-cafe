<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\VenueType;
use App\Framework\Errors\NotFoundException;
use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\View\ViewRenderer;
use App\Http\DTOs\ListPageUrls;
use App\Http\FormRequests\ListRequest;
use App\Models\Town;
use App\Models\Venue;
use App\Repositories\TownRepository;
use App\Services\ListVenuePageService;
use App\Services\TownResolver;

/**
 * @phpstan-import-type ListValidated from ListRequest
 * @phpstan-import-type VenueMinimalFromDatabase from Venue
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
        ListRequest $listRequest,
        ViewRenderer $viewRenderer,
        TownResolver $townResolver,
        ListVenuePageService $listVenuePageService,
        string $townStr,
    ): Response {
        $town = $townResolver->resolve($townStr, $listRequest->ip());

        /** @var ListValidated */
        $validated = $listRequest->validate();

        [$totalPages, $venues] = $listVenuePageService->get(
            $town->id,
            $validated['page'],
            self::PAGE_SIZE,
            $validated['types'],
            $validated['open_now'],
            $validated['order_by'],
        );

        // Generate "current", "next", and "prev" URLs for pagination
        $listPageUrls = ListPageUrls::from(
            self::HTML_ROUTE,
            $totalPages,
            $validated['page'],
            $validated['types'],
            $validated['open_now'],
            $town->nameUrl,
        );

        $isType = fn (VenueType $venueType): bool => in_array($venueType, $validated['types'], strict: true);

        return $viewRenderer->render(
            status: 200,
            page: 'list',
            layoutParameters: [
                'search'    => true,
                'canonical' => $listPageUrls->canonical,
            ],
            headParameters: [
                'urls'      => $listPageUrls,
                'pageTitle' => "{$town->name}'s Dog-Friendly Cafes!",
            ],
            bodyParameters: [
                'page'          => $validated['page'],
                'totalPages'    => $totalPages,
                'town'          => $town,
                'cafe'          => $isType(VenueType::Cafe),
                'restaurant'    => $isType(VenueType::Restaurant),
                'bar'           => $isType(VenueType::Bar),
                'open_now'      => $validated['open_now'],
                'urls'          => $listPageUrls,
                'venues'        => $venues,
            ],
        );
    }

    #[Get(path: self::API_ROUTE . '/:townStr')]
    /**
     * Return list of Venues for lazy-loading the Venues list page.
     */
    public function listJson(ListRequest $listRequest, TownRepository $townRepository, ListVenuePageService $listVenuePageService, string $townStr): Response
    {
        $town = $townStr === ''
            ? null
            : $townRepository->findByNameUrlLower($townStr);

        if (!$town instanceof Town) {
            throw new NotFoundException();
        }

        /** @var ListValidated */
        $validated = $listRequest->validate();

        [$totalPages, $venues] = $listVenuePageService->get(
            $town->id,
            $validated['page'],
            self::PAGE_SIZE,
            $validated['types'],
            $validated['open_now'],
            $validated['order_by'],
        );

        return Response::json(200, [
            'items'         => array_map(ListVenuePageService::processForJson(...), $venues),
            'totalPages'    => $totalPages,
            'timestamp'     => $validated['timestamp'],
        ]);
    }
}
