<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\Session\FormTokenHandler;
use App\Framework\Support\BuiltUrl;
use App\Framework\View\ViewRenderer;
use App\Http\FormRequests\LoginRedirectRequest;
use App\Http\FormRequests\LoginRequest;
use App\Login\LoginProviderError;
use App\Services\LoginService;
use App\Views\LoginPage;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;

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
            page: new LoginPage(
                urlGoogle: $loginService->getLoginUrlGoogle(self::REDIRECT_ROUTE_GOOGLE, $state),
                urlDiscord: $loginService->getLoginUrlDiscord(self::REDIRECT_ROUTE_DISCORD, $state),
                loginProviderError: $loginService->takeFailure(),
            ),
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

        return $this->afterLogin(
            result: $loginService->processLoginGoogle($validated['code'], self::REDIRECT_ROUTE_GOOGLE),
            loginService: $loginService,
        );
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

        return $this->afterLogin(
            result: $loginService->processLoginDiscord($validated['code'], self::REDIRECT_ROUTE_DISCORD),
            loginService: $loginService,
        );
    }

    /**
     * Sends the person to the page that prompted the login, or the home page when none did. After a failure, sends them
     * back to the login page, which says why.
     *
     * @param Success<null>|Failure<LoginProviderError> $result
     */
    private function afterLogin(Success|Failure $result, LoginService $loginService): Response
    {
        if ($result instanceof Failure) {
            $loginService->storeFailure($result->error);

            // The login page forgets a location it isn't given
            return Response::redirect(
                status: 303,
                url: BuiltUrl::of('/login?location=' . urlencode($loginService->getPreLoginLocation()->address)),
            );
        }

        return Response::redirect(status: 303, url: $loginService->getPreLoginLocation());
    }
}
