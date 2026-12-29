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
use App\OpeningHours\LocalTime;
use App\Session\FavouriteSessionStore;
use App\Venues\Among;
use App\Venues\ListedVenue;
use App\Venues\ListedVenueJson;
use App\Venues\Pages;
use App\Venues\VenueListPage;
use App\Venues\VenueReference;
use App\Venues\Venues;
use App\Venues\VenueSearch;
use App\Venues\VenueSummary;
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
        Venues $venues,
        FavouriteSessionStore $favouriteSessionStore,
        Clock $clock,
    ): Response {
        $auth->guard(VisitorResponse::LoginPage);

        /** @var ListValidated */
        $validated = $listRequest->validate();

        $venueListPage = $this->page(
            validated: $validated,
            favourites: $favouriteSessionStore->getAll(),
            venues: $venues,
            clock: $clock,
        );

        $listPageUrls = ListPageUrls::from(
            base: self::HTML_ROUTE,
            totalPages: $venueListPage->totalPages,
            page: $validated['page'],
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            townNameUrl: null,
        );

        return $viewRenderer->render(
            status: 200,
            page: new FavouritesPage(
                page: $validated['page'],
                totalPages: $venueListPage->totalPages,
                listPageUrls: $listPageUrls,
                venues: $venueListPage->venues,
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
        Venues $venues,
        FavouriteSessionStore $favouriteSessionStore,
        Clock $clock,
    ): Response {
        $auth->guard(VisitorResponse::Unauthorized);

        /** @var ListValidated */
        $validated = $listRequest->validate();

        $venueListPage = $this->page(
            validated: $validated,
            favourites: $favouriteSessionStore->getAll(),
            venues: $venues,
            clock: $clock,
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

    #[Post(path: '/api/v1/favs')]
    /**
     * Add a favourite Venue for the logged-in user.
     */
    public function favAdd(
        FavRequest $favRequest,
        Auth $auth,
        FavouriteSessionStore $favouriteSessionStore,
        Venues $venues,
    ): Response {
        $auth->guard(VisitorResponse::Unauthorized);

        /** @var FavValidated */
        $validated = $favRequest->validate();
        $id = $venues->findId($validated['ext_id']);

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
        Venues $venues,
        string $extId,
    ): Response {
        $auth->guard(VisitorResponse::Unauthorized);

        if (!VenueReference::mightBeExtId($extId)) {
            throw new NotFoundException();
        }

        $id = $venues->findId($extId);

        if ($id === null) {
            throw new NotFoundException();
        }

        $favouriteSessionStore->delete($id);

        return Response::noContent();
    }

    /**
     * @param ListValidated $validated
     * @param list<int<1, max>> $favourites
     */
    private function page(array $validated, array $favourites, Venues $venues, Clock $clock): VenueListPage
    {
        $localTime = LocalTime::at($clock->now(), Locality::UnitedKingdom);
        $venueSearch = VenueSearch::of(
            venueArea: Among::of($favourites),
            types: $validated['types'],
            openingFilter: $validated['open_now'],
            localTime: $localTime,
        );

        return VenueListPage::of(
            totalPages: Pages::count($venues->count($venueSearch), self::PAGE_SIZE),
            venues: array_map(
                callback: static fn (VenueSummary $venueSummary): ListedVenue => ListedVenue::at($venueSummary, $localTime),
                array: $venues->page(
                    venueSearch: $venueSearch,
                    venueOrderBy: $validated['order_by'],
                    page: $validated['page'],
                    pageSize: self::PAGE_SIZE,
                ),
            ),
        );
    }
}
