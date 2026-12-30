<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locality;
use App\Favourites\Favourites;
use App\Framework\Session\Auth;
use App\Framework\Support\StandardTypes;
use App\Framework\View\ViewRenderer;
use App\Http\ApiResponse;
use App\Http\DTOs\ListPageUrls;
use App\Http\ErrorResponses;
use App\Input\FormFields;
use App\Input\InputErrors;
use App\Input\InputNumber;
use App\OpeningHours\LocalTime;
use App\Venues\Among;
use App\Venues\ListedVenue;
use App\Venues\ListedVenueJson;
use App\Venues\ListQuery;
use App\Venues\Pages;
use App\Venues\VenueListPage;
use App\Venues\VenueReference;
use App\Venues\Venues;
use App\Venues\VenueSearch;
use App\Venues\VenueSummary;
use App\Views\FavouritesPage;
use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpHttpServer\EmptyStatus;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class FavouriteController
{
    public const string HTML_ROUTE = '/favs';

    private const int PAGE_SIZE = 20;

    public function __construct(
        private ViewRenderer $viewRenderer,
        private ErrorResponses $errorResponses,
        private Auth $auth,
        private Venues $venues,
        private Favourites $favourites,
        private Clock $clock,
    ) {
    }

    /**
     * Render a page showing a list of Venues favourited by the logged-in user.
     */
    public function favsHtml(WebRequest $webRequest): WebResponse
    {
        $appUserId = $this->auth->id();

        if ($appUserId === null) {
            return $this->errorResponses->logInFirst($webRequest);
        }

        $listQuery = ListQuery::in($webRequest->query());
        $venueListPage = $this->page($listQuery, $appUserId);
        $listPageUrls = ListPageUrls::from(
            base: self::HTML_ROUTE,
            totalPages: $venueListPage->totalPages,
            page: $listQuery->page,
            types: $listQuery->venueFilters->types,
            openingFilter: $listQuery->venueFilters->openingFilter,
            townNameUrl: null,
        );

        if (!$listPageUrls instanceof ListPageUrls) {
            return $this->errorResponses->notFound($webRequest);
        }

        return $this->viewRenderer->render(
            responseStatus: ResponseStatus::Ok,
            page: new FavouritesPage(
                page: $listQuery->page,
                totalPages: $venueListPage->totalPages,
                listPageUrls: $listPageUrls,
                venues: $venueListPage->venues,
            ),
        );
    }

    /**
     * Return list of Venues for lazy-loading the Favourites page for the logged-in user.
     */
    public function favsJson(WebRequest $webRequest): WebResponse
    {
        $appUserId = $this->auth->id();

        if ($appUserId === null) {
            return $this->errorResponses->notLoggedIn($webRequest);
        }

        $requestFields = $webRequest->query();
        $venueListPage = $this->page(ListQuery::in($requestFields), $appUserId);

        return ApiResponse::of(
            responseStatus: ResponseStatus::Ok,
            content: [
                'items'         => array_map(ListedVenueJson::encode(...), $venueListPage->venues),
                'totalPages'    => $venueListPage->totalPages,
                'timestamp'     => InputNumber::whole($requestFields->first('timestamp') ?? ''),
            ],
        );
    }

    /**
     * Add a favourite Venue for the logged-in user.
     */
    public function favAdd(WebRequest $webRequest): WebResponse
    {
        $appUserId = $this->auth->id();

        if ($appUserId === null) {
            return $this->errorResponses->notLoggedIn($webRequest);
        }

        $result = VenueReference::extIdIn(FormFields::in($webRequest));

        if ($result instanceof Failure) {
            return $this->errorResponses->invalidInput(
                webRequest: $webRequest,
                inputErrors: InputErrors::among(ImmutableList::fromArray([$result])),
            );
        }

        $id = $this->venues->findId($result->value);

        if ($id === null) {
            return $this->errorResponses->notFound($webRequest);
        }

        $this->favourites->add(
            appUserId: $appUserId,
            venueId: $id,
            venueExtId: $result->value,
        );

        return ApiResponse::of(ResponseStatus::Created, ['success' => true]);
    }

    /**
     * Delete a favourite Venue for the logged-in user.
     */
    public function favDel(WebRequest $webRequest, string $extId): WebResponse
    {
        $appUserId = $this->auth->id();

        if ($appUserId === null) {
            return $this->errorResponses->notLoggedIn($webRequest);
        }

        $id = VenueReference::mightBeExtId($extId) ? $this->venues->findId($extId) : null;

        if ($id === null) {
            return $this->errorResponses->notFound($webRequest);
        }

        $this->favourites->remove($appUserId, $id);

        return WebResponse::empty(EmptyStatus::NoContent);
    }

    /**
     * @param PosInt $appUserId
     */
    private function page(ListQuery $listQuery, int $appUserId): VenueListPage
    {
        $localTime = LocalTime::at($this->clock->now(), Locality::UnitedKingdom);
        $venueSearch = VenueSearch::of(
            venueArea: Among::of($this->favourites->venueIdsOf($appUserId)),
            types: $listQuery->venueFilters->types,
            openingFilter: $listQuery->venueFilters->openingFilter,
            localTime: $localTime,
        );

        return VenueListPage::of(
            totalPages: Pages::count($this->venues->count($venueSearch), self::PAGE_SIZE),
            venues: array_map(
                callback: static fn (VenueSummary $venueSummary): ListedVenue => ListedVenue::at($venueSummary, $localTime),
                array: $this->venues->page(
                    venueSearch: $venueSearch,
                    venueOrderBy: $listQuery->venueOrderBy,
                    page: $listQuery->page,
                    pageSize: self::PAGE_SIZE,
                ),
            ),
        );
    }
}
