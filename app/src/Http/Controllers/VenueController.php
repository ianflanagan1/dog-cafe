<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locality;
use App\Favourites\Favourites;
use App\Favourites\FavouriteState;
use App\Framework\Session\Auth;
use App\Framework\View\ViewRenderer;
use App\Http\ApiResponse;
use App\Http\ErrorResponses;
use App\Input\InputErrors;
use App\OpeningHours\LocalTime;
use App\Venues\ListedVenue;
use App\Venues\ListedVenueJson;
use App\Venues\VenueDetails;
use App\Venues\VenueReference;
use App\Venues\Venues;
use App\Venues\VenueSummary;
use App\Views\VenuePage;
use IanFlanagan\PhpClock\Clock;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;

final readonly class VenueController
{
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
     * Return the minimal details of a venue, when the user selects a Venue on the map.
     */
    public function venueMinimal(WebRequest $webRequest): WebResponse
    {
        $result = VenueReference::extIdIn($webRequest->query());

        if ($result instanceof Failure) {
            return $this->errorResponses->invalidInput(
                webRequest: $webRequest,
                inputErrors: InputErrors::among(ImmutableList::fromArray([$result])),
            );
        }

        $venueSummary = $this->venues->findSummary($result->value);

        if (!$venueSummary instanceof VenueSummary) {
            return $this->errorResponses->notFound($webRequest);
        }

        return ApiResponse::of(
            responseStatus: ResponseStatus::Ok,
            content: [
                'venue' => ListedVenueJson::encode(ListedVenue::at(
                    venueSummary: $venueSummary,
                    localTime: LocalTime::at($this->clock->now(), Locality::UnitedKingdom),
                )),
            ],
        );
    }

    /**
     * Render a details page for a particular Venue.
     */
    public function venueFull(WebRequest $webRequest, string $venueReference): WebResponse
    {
        $venueDetails = match (true) {
            VenueReference::mightBeExtId($venueReference)    => $this->venues->findDetailsByExtId($venueReference),
            VenueReference::mightBeHumanUrl($venueReference) => $this->venues->findDetailsByHumanUrl($venueReference),
            default                                          => null,
        };

        if (!$venueDetails instanceof VenueDetails) {
            return $this->errorResponses->notFound($webRequest);
        }

        $appUserId = $this->auth->id();
        $isFavourite = $appUserId !== null && in_array(
            needle: $venueDetails->id,
            haystack: $this->favourites->venueIdsOf($appUserId),
            strict: true,
        );

        return $this->viewRenderer->render(
            responseStatus: ResponseStatus::Ok,
            page: new VenuePage(
                venue: $venueDetails,
                favouriteState: $isFavourite ? FavouriteState::Saved : FavouriteState::NotSaved,
                loginState: $this->auth->loginState(),
            ),
        );
    }
}
