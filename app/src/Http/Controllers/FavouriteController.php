<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locality;
use App\Framework\Errors\NotFoundException;
use App\Framework\Errors\SystemException;
use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Delete;
use App\Framework\Routing\Attributes\Get;
use App\Framework\Routing\Attributes\Post;
use App\Framework\Session\Auth;
use App\Framework\Session\VisitorResponse;
use App\Framework\View\ViewRenderer;
use App\Http\DTOs\ListPageUrls;
use App\Http\FormRequests\FavRequest;
use App\Http\FormRequests\ListRequest;
use App\Models\Venue;
use App\OpeningHours\LocalTime;
use App\Repositories\VenueHydrator;
use App\Repositories\VenueRepository;
use App\Session\FavouriteSessionStore;
use App\Views\FavouritesPage;
use IanFlanagan\PhpClock\Clock;

/**
 * @phpstan-import-type ListValidated from ListRequest
 * @phpstan-import-type FavValidated from FavRequest
 */
final readonly class FavouriteController extends Controller
{
    public const int PAGE_SIZE = 20;

    private const string HTML_ROUTE = '/favs';

    private const string API_ROUTE = '/api/v1/search-favs';

    #[Get(path: self::HTML_ROUTE)]
    /**
     * Render a page showing a list of Venues favourited by the logged-in user.
     */
    public function favsHtml(
        ListRequest $listRequest,
        ViewRenderer $viewRenderer,
        Auth $auth,
        VenueRepository $venueRepository,
        FavouriteSessionStore $favouriteSessionStore,
        Clock $clock,
    ): Response {
        $auth->guard(VisitorResponse::LoginPage);

        /** @var ListValidated */
        $validated = $listRequest->validate();

        $localTime = LocalTime::at($clock->now(), Locality::UnitedKingdom);

        ['total_pages' => $totalPages, 'venues' => $rows] = $venueRepository->getVenuePageRawForFavs(
            favourites: $favouriteSessionStore->getAll(),
            page: $validated['page'],
            pageSize: self::PAGE_SIZE,
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            venueOrderBy: $validated['order_by'],
            localTime: $localTime,
        );

        $listPageUrls = ListPageUrls::from(
            base: self::HTML_ROUTE,
            totalPages: $totalPages,
            page: $validated['page'],
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            townNameUrl: null,
        );

        $venues = array_map(VenueHydrator::processTypes(...), $rows);
        $venues = array_map(
            callback: fn (array $v): array => VenueHydrator::processOpeningTimes($v, $localTime),
            array: $venues,
        );

        return $viewRenderer->render(
            status: 200,
            page: new FavouritesPage(
                page: $validated['page'],
                totalPages: $totalPages,
                listPageUrls: $listPageUrls,
                venues: $venues,
            ),
        );
    }

    #[Get(path: self::API_ROUTE)]
    /**
     * Return list of Venues for lazy-loading the Favourites page for the logged-in user.
     */
    public function fansJson(
        ListRequest $listRequest,
        Auth $auth,
        VenueRepository $venueRepository,
        FavouriteSessionStore $favouriteSessionStore,
        Clock $clock,
    ): Response {
        $auth->guard(VisitorResponse::Unauthorized);

        /** @var ListValidated */
        $validated = $listRequest->validate();

        $localTime = LocalTime::at($clock->now(), Locality::UnitedKingdom);

        ['total_pages' => $totalPages, 'venues' => $rows] = $venueRepository->getVenuePageRawForFavs(
            favourites: $favouriteSessionStore->getAll(),
            page: $validated['page'],
            pageSize: self::PAGE_SIZE,
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            venueOrderBy: $validated['order_by'],
            localTime: $localTime,
        );

        $venues = array_map(VenueHydrator::processTypes(...), $rows);
        $venues = array_map(
            callback: fn (array $v): array => VenueHydrator::processOpeningTimes($v, $localTime),
            array: $venues,
        );

        return Response::json(
            status: 200,
            content: [
                'items'         => $venues,
                'totalPages'    => $totalPages,
                'timestamp'     => $validated['timestamp'],
            ],
        );
    }

    #[Post(path: '/api/v1/favs')]
    /**
     * Add a favourite Venue for the logged-in user.
     */
    public function favAdd(
        FavRequest $favRequest,
        Auth $auth,
        FavouriteSessionStore $favouriteSessionStore,
        VenueRepository $venueRepository,
    ): Response {
        $auth->guard(VisitorResponse::Unauthorized);

        /** @var FavValidated */
        $validated = $favRequest->validate();
        $id = $venueRepository->findIdByExtId($validated['ext_id']);

        if ($id === null) {
            throw new NotFoundException();
        }

        if (!$favouriteSessionStore->add($id, $validated['ext_id'])) {
            throw new SystemException();
        }

        return Response::json(status: 201, content: ['success' => true]);
    }

    #[Delete(path: '/api/v1/favs/:extId')]
    /**
     * Delete a favourite Venue for the logged-in user.
     */
    public function favDel(
        Auth $auth,
        FavouriteSessionStore $favouriteSessionStore,
        VenueRepository $venueRepository,
        string $extId,
    ): Response {
        $auth->guard(VisitorResponse::Unauthorized);

        if (!Venue::stringMightBeExtId($extId)) {
            throw new NotFoundException();
        }

        /** @var non-empty-string $extId */

        $id = $venueRepository->findIdByExtId($extId);

        if ($id === null) {
            throw new NotFoundException();
        }

        $favouriteSessionStore->delete($id);

        return Response::noContent();
    }
}
