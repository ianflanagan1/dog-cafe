<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Support\BuiltUrl;
use App\Framework\View\ViewRenderer;
use App\Http\ErrorResponses;
use App\Login\LoginAttempts;
use App\Login\LoginProviderError;
use App\Services\LoginService;
use App\Views\LoginPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpHttpServer\RedirectStatus;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;

final readonly class LoginController
{
    // COUPLED:oauth-redirect-paths: login-controller
    // COUPLED:google-redirect-path: login-controller
    public const string REDIRECT_GOOGLE  = '/redirect-google-login';

    // COUPLED:discord-redirect-path: login-controller
    public const string REDIRECT_DISCORD = '/redirect-discord-login';

    // COUPLED:oauth-redirect-paths:END

    public function __construct(
        private ViewRenderer $viewRenderer,
        private ErrorResponses $errorResponses,
        private LoginService $loginService,
        private LoginAttempts $loginAttempts,
    ) {
    }

    /**
     * Render login page.
     */
    public function login(WebRequest $webRequest): WebResponse
    {
        $loginProviderError = $this->loginAttempts->takeFailure();
        $state = $this->loginAttempts->newState();
        $cookie = $this->loginAttempts->begin($state, $webRequest->query()->first('location'));
        $webResponse = $this->viewRenderer->render(
            responseStatus: ResponseStatus::Ok,
            page: new LoginPage(
                urlGoogle: $this->loginService->getLoginUrlGoogle(self::REDIRECT_GOOGLE, $state),
                urlDiscord: $this->loginService->getLoginUrlDiscord(self::REDIRECT_DISCORD, $state),
                loginProviderError: $loginProviderError,
            ),
        );

        return $cookie instanceof Cookie ? $webResponse->withCookie($cookie) : $webResponse;
    }

    /**
     * Handle to callback from Google OAuth.
     */
    public function redirectGoogleLogin(WebRequest $webRequest): WebResponse
    {
        $requestFields = $webRequest->query();
        $returnUrl = $this->loginAttempts->finish($requestFields->first('state') ?? '');

        return $returnUrl instanceof SafeUrl
            ? $this->afterLogin(
                result: $this->loginService->processLoginGoogle($requestFields->first('code') ?? '', self::REDIRECT_GOOGLE),
                returnUrl: $returnUrl,
            )
            : $this->errorResponses->forbidden();
    }

    /**
     * Handle to callback from Discord OAuth.
     */
    public function redirectDiscordLogin(WebRequest $webRequest): WebResponse
    {
        $requestFields = $webRequest->query();
        $returnUrl = $this->loginAttempts->finish($requestFields->first('state') ?? '');

        return $returnUrl instanceof SafeUrl
            ? $this->afterLogin(
                result: $this->loginService->processLoginDiscord($requestFields->first('code') ?? '', self::REDIRECT_DISCORD),
                returnUrl: $returnUrl,
            )
            : $this->errorResponses->forbidden();
    }

    /**
     * Sends the person to the page to return to. After a failure, sends them
     * back to the login page, which says why.
     *
     * @param Success<Cookie>|Failure<LoginProviderError> $result
     */
    private function afterLogin(Success|Failure $result, SafeUrl $returnUrl): WebResponse
    {
        if ($result instanceof Failure) {
            $this->loginAttempts->keepFailure($result->error);

            return WebResponse::redirect(
                status: RedirectStatus::SeeOther,
                url: BuiltUrl::of('/login?location=' . urlencode($returnUrl->address)),
            );
        }

        return WebResponse::redirect(RedirectStatus::SeeOther, $returnUrl)->withCookie($result->value);
    }
}
