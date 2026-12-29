<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Session\Auth;
use App\Framework\Support\BuiltUrl;
use App\Framework\Support\StandardTypes;
use App\Login\LoginProvider;
use App\Login\LoginProviderError;
use App\Login\NotGiven;
use App\Login\ProviderAccount;
use App\Users\AppUser;
use App\Users\AppUsers;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use SensitiveParameter;
use Uri\Rfc3986\Uri;

/**
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class LoginService
{
    private const string GOOGLE_AUTHORIZE_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const string DISCORD_AUTHORIZE_URL = 'https://discord.com/oauth2/authorize';

    /**
     * @param array{
     *      googleClientId: non-empty-string,
     *      discordClientId: non-empty-string,
     * } $config
     * @param non-empty-string $appUrl Base URL without trailing slash, e.g. `https://example.com`
     */
    public function __construct(
        private array $config,
        private AppUsers $appUsers,
        private AppUserPictureService $appUserPictureService,
        private Auth $auth,
        private LoginProvider $google,
        private LoginProvider $discord,
        private string $appUrl,
        private Log $log,
    ) {
    }

    /**
     * Generates the full Google OAuth2 login URL for use on the login page.
     *
     * @param non-empty-string $route Relative path for the OAuth2 redirect_uri.
     * @param string $state Single-use token the callback must return, to reject forged logins.
     */
    public function getLoginUrlGoogle(string $route, #[SensitiveParameter] string $state): SafeUrl
    {
        return $this->authorizeUrl(
            authorizeUrl: self::GOOGLE_AUTHORIZE_URL,
            query: [
                'response_type'     => 'code',
                'access_type'       => 'online',
                'client_id'         => $this->config['googleClientId'],
                'redirect_uri'      => $this->appUrl . $route,
                'state'             => $state,
                'scope'             => 'email profile',
                'approval_prompt'   => 'auto',
            ],
        );

        // https://console.cloud.google.com
    }

    /**
     * Generates the full Discord OAuth2 login URL for use on the login page.
     *
     * @param non-empty-string $route Relative path for the OAuth2 redirect_uri.
     * @param string $state Single-use token the callback must return, to reject forged logins.
     */
    public function getLoginUrlDiscord(string $route, #[SensitiveParameter] string $state): SafeUrl
    {
        return $this->authorizeUrl(
            authorizeUrl: self::DISCORD_AUTHORIZE_URL,
            query: [
                'client_id'         => $this->config['discordClientId'],
                'response_type'     => 'code',
                'redirect_uri'      => $this->appUrl . $route,
                'state'             => $state,
                'scope'             => 'identify email',
            ],
        );

        // https://discord.com/developers/applications
    }

    /**
     * Logs in the user the provider's code is for. A login that fails is logged, and leaves nobody logged in.
     *
     * @param non-empty-string $route
     * @return Success<null>|Failure<LoginProviderError>
     */
    public function processLoginGoogle(#[SensitiveParameter] mixed $code, string $route): Success|Failure
    {
        return $this->logIn(
            loginProvider: $this->google,
            code: $code,
            route: $route,
        );
    }

    /**
     * Logs in the user the provider's code is for. A login that fails is logged, and leaves nobody logged in.
     *
     * @param non-empty-string $route
     * @return Success<null>|Failure<LoginProviderError>
     */
    public function processLoginDiscord(#[SensitiveParameter] mixed $code, string $route): Success|Failure
    {
        return $this->logIn(
            loginProvider: $this->discord,
            code: $code,
            route: $route,
        );
    }

    /**
     * @param non-empty-string $route
     * @return Success<null>|Failure<LoginProviderError>
     */
    private function logIn(LoginProvider $loginProvider, #[SensitiveParameter] mixed $code, string $route): Success|Failure
    {
        if (!is_string($code) || $code === '') {
            $this->log->record(LogEvent::of(
                level: LogLevel::Warning,
                message: 'A login failed',
                fields: ['error' => LoginProviderError::NoCode->name],
            ));
            return Failure::of(LoginProviderError::NoCode);
        }

        $result = $loginProvider->account($code, $this->appUrl . $route);

        if ($result instanceof Failure) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Warning,
                message: 'A login failed',
                fields: ['error' => $result->error->name],
            ));
            return $result;
        }

        $this->logInAs($result->value);

        return Success::of(null);
    }

    private function logInAs(ProviderAccount $providerAccount): void
    {
        $name = $providerAccount->name === NotGiven::ByProvider ? null : $providerAccount->name;
        $pictureUrl = $providerAccount->pictureUrl === NotGiven::ByProvider ? null : $providerAccount->pictureUrl;
        $appUser = $this->appUsers->findByEmail($providerAccount->email);

        // Existing user
        if ($appUser instanceof AppUser) {
            $id = $appUser->id;

            $pictureFilename = $this->appUserPictureService->updateIfChanged(
                appUserId: $id,
                existingFilename: is_string($appUser->picture) ? $appUser->picture : null,
                newUrl: $pictureUrl,
                uniqueSuffix: $providerAccount->email,
            );

            // New user
        } else {
            $pictureFilename = $pictureUrl !== null
                ? $this->appUserPictureService->save($pictureUrl, $providerAccount->email)
                : null;

            $id = $this->appUsers->add(
                email: $providerAccount->email,
                name: $name,
                picture: $pictureFilename,
            );
        }

        $this->auth->login($id, $pictureFilename);
    }

    /**
     * @param non-empty-string $authorizeUrl
     * @param array<non-empty-string, string> $query
     */
    private function authorizeUrl(string $authorizeUrl, #[SensitiveParameter] array $query): SafeUrl
    {
        return BuiltUrl::of(
            new Uri($authorizeUrl)
                ->withQuery(http_build_query(data: $query, encoding_type: PHP_QUERY_RFC3986))
                ->toString(),
        );
    }
}


// Other Oauth providers

// Microsoft
// https://portal.azure.com
/*
$parameters = [
    'client_id'     => $this->config['microsoftAppId'],
    'redirect_uri'  => 'http://localhost:8000/redirect-microsoft',
    'response_type' => 'token',
    'scope'         => 'https://graph.microsoft.com/User.Read',
    'state'         => session_id(),
];
$urlMicrosoft = 'https://login.microsoftonline.com/' . $this->config['microsoftTenantId'] . '/oauth2/v2.0/authorize?' . http_build_query($parameters);
// https://www.youtube.com/watch?v=GLV8XtUWVjk
*/

// Facebook: requires domain and business verification
// https://developers.facebook.com/

// Twitter: requires domain
// https://developer.x.com/

// Amazon: needs privacy policy url
// https://developer.amazon.com/

// LinkedIn: needs company linkedin profile
// https://www.linkedin.com/developers/apps/new

// Apple: error creating account
// https://developer.apple.com/
