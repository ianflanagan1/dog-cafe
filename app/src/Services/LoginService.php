<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Session\Auth;
use App\Framework\Session\SessionInterface;
use App\Framework\Support\BuiltUrl;
use App\Framework\Support\StandardTypes;
use App\Login\LoginProvider;
use App\Login\LoginProviderError;
use App\Login\NotGiven;
use App\Login\ProviderAccount;
use App\Models\AppUser;
use App\Repositories\AppUserRepository;
use App\Session\FavouriteSessionStore;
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

    private const string SESSION_KEY_PRE_LOGIN_LOCATION = 'loginLocation';

    private const string SESSION_KEY_FAILURE = 'loginFailure';

    /**
     * @param array{
     *      googleClientId: non-empty-string,
     *      discordClientId: non-empty-string,
     * } $config
     * @param non-empty-string $appUrl Base URL without trailing slash, e.g. `https://example.com`
     */
    public function __construct(
        private array $config,
        private AppUserRepository $appUserRepository,
        private SessionInterface $session,
        private FavouriteSessionStore $favouriteSessionStore,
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
     * @param non-empty-string $state Single-use token the callback must return, to reject forged logins.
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
     * @param non-empty-string $state Single-use token the callback must return, to reject forged logins.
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
     * Stores the page to return to after login, in place of any stored earlier. Without a location, or with one that isn't
     * a path on this site, the login returns to the home page.
     *
     * @param ?string $location As Request gives it, already decoded
     */
    public function storePreLoginLocation(?string $location): void
    {
        $result = SafeUrl::parseLocalPath($location ?? '');

        $this->session->put(
            key: self::SESSION_KEY_PRE_LOGIN_LOCATION,
            value: $result instanceof Success ? $result->value->address : null,
        );
    }

    /**
     * The page to return to after login: the stored one, or the home page.
     */
    public function getPreLoginLocation(): SafeUrl
    {
        $location = $this->session->get(self::SESSION_KEY_PRE_LOGIN_LOCATION);

        // Checked again, as a session from before locations were checked may hold any address
        $result = SafeUrl::parseLocalPath(is_string($location) ? $location : '');

        return $result instanceof Success ? $result->value : SafeUrl::fromLiteral('/');
    }

    /**
     * Keeps why a login failed, for the login page to say.
     */
    public function storeFailure(LoginProviderError $loginProviderError): void
    {
        $this->session->put(self::SESSION_KEY_FAILURE, $loginProviderError->value);
    }

    /**
     * Why the last login failed, given once. Null when none has failed since.
     */
    public function takeFailure(): ?LoginProviderError
    {
        $stored = $this->session->get(self::SESSION_KEY_FAILURE);

        if ($stored !== null) {
            $this->session->put(key: self::SESSION_KEY_FAILURE, value: null);
        }

        return is_string($stored) ? LoginProviderError::tryFrom($stored) : null;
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
        $appUser = $this->appUserRepository->findByEmail($providerAccount->email);

        // Existing user
        if ($appUser instanceof AppUser) {
            $id = $appUser->id;

            $pictureFilename = $this->appUserPictureService->updateIfChanged(
                appUserId: $id,
                existingFilename: $appUser->picture,
                newUrl: $pictureUrl,
                uniqueSuffix: $providerAccount->email,
            );

            // New user
        } else {
            $pictureFilename = $pictureUrl !== null
                ? $this->appUserPictureService->save($pictureUrl, $providerAccount->email)
                : null;

            $id = $this->appUserRepository->save(
                email: $providerAccount->email,
                name: $name,
                picture: $pictureFilename,
            );
        }

        $this->auth->login($id, $pictureFilename);
        $this->favouriteSessionStore->refresh($id);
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
