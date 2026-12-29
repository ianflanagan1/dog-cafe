<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Controllers\AccountManagementController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\ListController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\SuggestController;
use App\Http\Controllers\TownController;
use App\Http\Controllers\VenueController;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpMessages\HttpMethod;
use IanFlanagan\PhpHttpServer\RedirectStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;

/**
 * Passes each request to the controller that answers it, by its method and its path. nginx passes on only the paths
 * that are here, so add a new one there too (deploy/nginx/nginx.conf).
 */
final readonly class Website
{
    public function __construct(
        private AccountManagementController $accountManagementController,
        private FavouriteController $favouriteController,
        private ListController $listController,
        private LoginController $loginController,
        private MapController $mapController,
        private SuggestController $suggestController,
        private TownController $townController,
        private VenueController $venueController,
        private ErrorResponses $errorResponses,
    ) {
    }

    public function answer(WebRequest $webRequest): WebResponse
    {
        $path = $webRequest->path();

        return match (self::method($webRequest) . " {$path}") {
            'GET /'                                    => $this->listController->listHtml(
                webRequest: $webRequest,
                townStr: '',
            ),
            'GET /list'                                => $this->listController->listHtml(
                webRequest: $webRequest,
                townStr: '',
            ),
            'GET /map'                                 => $this->mapController->map(
                webRequest: $webRequest,
                townStr: '',
            ),
            'GET /api/v1/search-map'                   => $this->mapController->searchMap($webRequest),
            'GET /api/v1/search-town'                  => $this->townController->searchTown($webRequest),
            'GET /api/v1/venue-short'                  => $this->venueController->venueMinimal($webRequest),
            'GET ' . FavouriteController::HTML_ROUTE   => $this->favouriteController->favsHtml($webRequest),
            'GET /api/v1/search-favs'                  => $this->favouriteController->favsJson($webRequest),
            'POST /api/v1/favs'                        => $this->favouriteController->favAdd($webRequest),
            'GET /suggest'                             => $this->suggestController->suggestGet($webRequest),
            'POST /suggest'                            => $this->suggestController->suggestPost($webRequest),
            'GET /login'                               => $this->loginController->login($webRequest),
            'GET ' . LoginController::REDIRECT_GOOGLE  => $this->loginController->redirectGoogleLogin($webRequest),
            'GET ' . LoginController::REDIRECT_DISCORD => $this->loginController->redirectDiscordLogin($webRequest),
            'GET /settings'                            => $this->accountManagementController->settings($webRequest),
            'POST /logout'                             => $this->accountManagementController->logout($webRequest),
            'DELETE /account'                          => $this->accountManagementController->deleteAccount($webRequest),
            'GET /docs'                                => self::docs(),
            default                                    => $this->answerUnder(
                webRequest: $webRequest,
                segments: explode('/', $path),
            ),
        };
    }

    /**
     * The method to answer by. A HEAD request is answered as a GET, and PHP leaves out the body.
     */
    private static function method(WebRequest $webRequest): string
    {
        return $webRequest->method === HttpMethod::Head ? HttpMethod::Get->value : $webRequest->method->value;
    }

    private static function docs(): WebResponse
    {
        return WebResponse::redirect(
            status: RedirectStatus::MovedPermanently,
            url: SafeUrl::fromLiteral('https://guiltless-pheasant-a99.notion.site/URLS-5bb81775fcbd4fbdac1910142f785f9f'),
        );
    }

    /**
     * The response to a path whose last segment names a town or a venue.
     *
     * @param non-empty-list<string> $segments
     */
    private function answerUnder(WebRequest $webRequest, array $segments): WebResponse
    {
        $last = array_last($segments);
        $parent = implode(
            separator: '/',
            array: array_slice(
                array: $segments,
                offset: 0,
                length: -1,
                preserve_keys: false,
            ),
        );

        return match (self::method($webRequest) . " {$parent}") {
            'GET /list'               => $this->listController->listHtml($webRequest, $last),
            'GET /api/v1/search-list' => $this->listController->listJson($webRequest, $last),
            'GET /map'                => $this->mapController->map($webRequest, $last),
            'GET /venue'              => $this->venueController->venueFull($webRequest, $last),
            'DELETE /api/v1/favs'     => $this->favouriteController->favDel($webRequest, $last),
            default                   => $this->errorResponses->notFound($webRequest),
        };
    }
}
