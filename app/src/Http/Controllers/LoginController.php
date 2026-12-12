<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\Session\FormTokenHandler;
use App\Framework\View\ViewRenderer;
use App\Http\FormRequests\LoginRedirectRequest;
use App\Http\FormRequests\LoginRequest;
use App\Services\LoginService;

/**
 * @phpstan-import-type LoginValidated from LoginRequest
 * @phpstan-import-type LoginRedirectValidated from LoginRedirectRequest
 */
final readonly class LoginController extends Controller
{
    // COUPLED:oauth-redirect-paths: login-controller
    // COUPLED:google-redirect-path: login-controller
    private const string REDIRECT_ROUTE_GOOGLE  = '/redirect-google-login';

    // COUPLED:discord-redirect-path: login-controller
    private const string REDIRECT_ROUTE_DISCORD = '/redirect-discord-login';

    // COUPLED:oauth-redirect-paths:END

    private const string OAUTH_STATE_KEY = 'oauthState';

    #[Get(path: '/login')]
    /**
     * Render login page.
     */
    public function login(LoginRequest $loginRequest, ViewRenderer $viewRenderer, LoginService $loginService, FormTokenHandler $formTokenHandler): Response
    {
        /** @var LoginValidated */
        $validated = $loginRequest->validate();

        // Store the route to return to after successful login
        $loginService->storePreLoginLocation($validated['location']);

        $state = $formTokenHandler->createToken(self::OAUTH_STATE_KEY);

        return $viewRenderer->render(
            status: 200,
            page: 'login',
            layoutParameters: [
                'search'    => false,
                'canonical' => '/login',
            ],
            headParameters: [
                'canonical' => '/login',
            ],
            bodyParameters: [
                'urlGoogle'     => $loginService->getLoginUrlGoogle(self::REDIRECT_ROUTE_GOOGLE, $state),
                'urlDiscord'    => $loginService->getLoginUrlDiscord(self::REDIRECT_ROUTE_DISCORD, $state),
            ],
        );
    }

    #[Get(path: self::REDIRECT_ROUTE_GOOGLE)]
    /**
     * Handle to callback from Google OAuth.
     */
    public function redirectGoogleLogin(LoginRedirectRequest $loginRedirectRequest, ViewRenderer $viewRenderer, LoginService $loginService, FormTokenHandler $formTokenHandler): Response
    {
        if (!$formTokenHandler->isValidToken(self::OAUTH_STATE_KEY, $loginRedirectRequest->formToken('state'))) {
            return $viewRenderer->error(403);
        }

        /** @var LoginRedirectValidated */
        $validated = $loginRedirectRequest->validate();

        $loginService->processLoginGoogle($validated['code'], self::REDIRECT_ROUTE_GOOGLE);
        return Response::redirect(303, $loginService->getPreLoginLocation());
    }

    #[Get(path: self::REDIRECT_ROUTE_DISCORD)]
    /**
     * Handle to callback from Discord OAuth.
     */
    public function redirectDiscordLogin(LoginRedirectRequest $loginRedirectRequest, ViewRenderer $viewRenderer, LoginService $loginService, FormTokenHandler $formTokenHandler): Response
    {
        if (!$formTokenHandler->isValidToken(self::OAUTH_STATE_KEY, $loginRedirectRequest->formToken('state'))) {
            return $viewRenderer->error(403);
        }

        /** @var LoginRedirectValidated */
        $validated = $loginRedirectRequest->validate();

        $loginService->processLoginDiscord($validated['code'], self::REDIRECT_ROUTE_DISCORD);
        return Response::redirect(303, $loginService->getPreLoginLocation());
    }
}
