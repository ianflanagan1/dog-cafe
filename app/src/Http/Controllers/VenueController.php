<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locality;
use App\Favourites\Favourites;
use App\Favourites\FavouriteState;
use App\Framework\Errors\NotFoundException;
use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\Routing\RouteNotFoundException;
use App\Framework\Session\Auth;
use App\Framework\View\ViewRenderer;
use App\Http\FormRequests\VenueShortRequest;
use App\OpeningHours\LocalTime;
use App\Venues\ListedVenue;
use App\Venues\ListedVenueJson;
use App\Venues\VenueDetails;
use App\Venues\VenueReference;
use App\Venues\Venues;
use App\Venues\VenueSummary;
use App\Views\VenuePage;
use IanFlanagan\PhpClock\Clock;

/**
 * @phpstan-import-type VenueShortValidated from VenueShortRequest
 */

final readonly class VenueController extends Controller
{
    #[Get(path: '/api/v1/venue-short')]
    /**
     * Return the minimal details of a venue, when the user selects a Venue on the map.
     */
    public function venueMinimal(VenueShortRequest $venueShortRequest, Venues $venues, Clock $clock): Response
    {
        /** @var VenueShortValidated */
        $validated = $venueShortRequest->validate();

        $venueSummary = $venues->findSummary($validated['ext_id']);

        if (!$venueSummary instanceof VenueSummary) {
            throw new NotFoundException();
        }

        return Response::json(
            status: 200,
            content: [
                'venue' => ListedVenueJson::encode(ListedVenue::at(
                    venueSummary: $venueSummary,
                    localTime: LocalTime::at($clock->now(), Locality::UnitedKingdom),
                )),
            ],
        );
    }

    #[Get(path: '/venue/:venueReference')]
    /**
     * Render a details page for a particular Venue.
     */
    public function venueFull(
        ViewRenderer $viewRenderer,
        Auth $auth,
        Venues $venues,
        Favourites $favourites,
        string $venueReference,
    ): Response {
        $venueDetails = match (true) {
            VenueReference::mightBeExtId($venueReference)    => $venues->findDetailsByExtId($venueReference),
            VenueReference::mightBeHumanUrl($venueReference) => $venues->findDetailsByHumanUrl($venueReference),
            default                                          => null,
        };

        if (!$venueDetails instanceof VenueDetails) {
            throw new RouteNotFoundException();
        }

        $appUserId = $auth->id();
        $isFavourite = $appUserId !== null && in_array(
            needle: $venueDetails->id,
            haystack: $favourites->venueIdsOf($appUserId),
            strict: true,
        );

        return $viewRenderer->render(
            status: 200,
            page: new VenuePage(
                venue: $venueDetails,
                favouriteState: $isFavourite ? FavouriteState::Saved : FavouriteState::NotSaved,
                loginState: $auth->loginState(),
            ),
        );
    }
}
