<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\HttpClient\HttpClientInterface;
use App\Framework\Session\Auth;
use App\Framework\Session\SessionInterface;
use App\Framework\Support\BuiltUrl;
use App\Framework\Support\Log;
use App\Framework\Support\StandardTypes;
use App\Models\AppUser;
use App\Repositories\AppUserRepository;
use App\Session\FavouriteSessionStore;
use Google\Client;
use Google\Service\Oauth2;
use Google\Service\Oauth2\Resource\Userinfo;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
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

    private const string DISCORD_TOKEN_URL = 'https://discordapp.com/api/oauth2/token';

    private const string DISCORD_USERS_URL = 'https://discordapp.com/api/users/@me';

    private const string DISCORD_AVATAR_URL_BASE = 'https://cdn.discordapp.com/avatars/';

    private const string SESSION_KEY_PRE_LOGIN_LOCATION = 'loginLocation';

    /**
     * @param array{
     *      googleClientId: non-empty-string,
     *      googleClientSecret: non-empty-string,
     *      discordClientId: non-empty-string,
     *      discordClientSecret: non-empty-string,
     * } $config
     * @param non-empty-string $appUrl Base URL without trailing slash, e.g. `https://example.com`
     */
    public function __construct(
        #[SensitiveParameter] private array $config,
        private AppUserRepository $appUserRepository,
        private SessionInterface $session,
        private FavouriteSessionStore $favouriteSessionStore,
        private AppUserPictureService $appUserPictureService,
        private Auth $auth,
        private HttpClientInterface $httpClient,
        private string $appUrl,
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
            self::GOOGLE_AUTHORIZE_URL,
            [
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
            self::DISCORD_AUTHORIZE_URL,
            [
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
     * @param string $code
     * @param non-empty-string $route
     */
    public function processLoginGoogle(#[SensitiveParameter] mixed $code, string $route): void
    {
        if (!$this->validateCode($code)) {
            return;
        }

        /** @phpstan-var string $code */

        $redirectUrl = $this->appUrl . $route;

        $client = new Client();
        $client->setClientId($this->config['googleClientId']);
        $client->setClientSecret($this->config['googleClientSecret']);
        $client->setRedirectUri($redirectUrl);

        $token = $client->fetchAccessTokenWithAuthCode($code);
        $accessToken = $token['access_token'] ?? null;

        if (!is_string($accessToken) || $accessToken === '') {
            Log::error('`access_token` invalid');
            return;
        }

        $client->setAccessToken($accessToken);

        /** @var Userinfo */
        $userinfoResource = new Oauth2($client)->userinfo;
        $userinfo = $userinfoResource->get();

        // https://github.com/googleapis/google-api-php-client-services/blob/main/src/Oauth2/Userinfo.php

        $email = $userinfo->email;
        $name = $userinfo->name;
        $pictureUrl = $userinfo->picture;

        // The model declares these as string, but fields the API didn't return are left null
        if (!is_string($email) || $email === '') { // @phpstan-ignore function.alreadyNarrowedType
            Log::errorWithValue('`email` invalid', $email);
            return;
        }

        if (!is_string($name)) { // @phpstan-ignore function.alreadyNarrowedType
            Log::errorWithValue('`name` invalid', $name);
            return;
        }

        if (!is_string($pictureUrl)) { // @phpstan-ignore function.alreadyNarrowedType
            Log::errorWithValue('`picture` invalid', $pictureUrl);
            return;
        }

        if ($name === '') {
            $name = null;
        }

        if ($pictureUrl === '') {
            $pictureUrl = null;
        }

        $this->handleLogin($email, $name, $pictureUrl);
    }

    /**
     * Logs in the user the provider's code is for. A login that fails is logged, and leaves nobody logged in.
     *
     * @param string $code
     * @param non-empty-string $route
     */
    public function processLoginDiscord(#[SensitiveParameter] mixed $code, string $route): void
    {
        if (!$this->validateCode($code)) {
            return;
        }

        /** @phpstan-var string $code */

        $accessToken = $this->discordAccessToken($code, $route);

        if ($accessToken === null) {
            return;
        }

        $userResponse = $this->httpClient->getJson(
            self::DISCORD_USERS_URL,
            [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/x-www-form-urlencoded',
            ],
        );

        // https://discord.com/developers/docs/resources/user#user-object

        // Example response
        // '{"id":"953560390363676693","username":"ianflanagan1","avatar":"57272cb844c4a89f4923614084e36559","discriminator":"0","public_flags":0,"flags":0,"banner":null,"accent_color":2237480,"global_name":"Ian Flanagan","avatar_decoration_data":null,"banner_color":"#222428","clan":null,"mfa_enabled":true,"locale":"en-US","premium_type":0,"email":"ianflanagan1@gmail.com","verified":true}'

        /**
         * array{
         *      id: string,
         *      username: string,
         *      discriminator: string,
         *      global_name: ?string,
         *      avatar: ?string,
         *      bot?: bool,
         *      system?: bool,
         *      mfa_enabled?: bool,
         *      banner?: ?string,
         *      accent_color?: ?int,
         *      locale?: string,
         *      verified?: bool,
         *      email?: ?string,
         *      flags?: int,
         *      premium_type?: int,
         *      public_flags?: int,
         *      avatar_decoration_data?: mixed,
         *      collectibles?: mixed,
         *      primary_guild?: mixed,
         *      banner_color?: ?string,
         *      clan?: mixed,
         * } $user
         */

        if ($userResponse instanceof Failure) {
            return;
        }

        $user = $userResponse->value;
        $id = self::nonEmptyString($user['id'] ?? null);
        $email = self::nonEmptyString($user['email'] ?? null);
        $avatar = self::nonEmptyString($user['avatar'] ?? null);

        if ($id === null || $email === null) {
            Log::errorWithValue($id === null ? '`id` invalid' : '`email` invalid', $user);
            return;
        }

        $this->handleLogin(
            $email,
            self::nonEmptyString($user['global_name'] ?? null),
            $avatar === null
                ? null
                : self::DISCORD_AVATAR_URL_BASE . $id . '/' . $avatar . '.jpg',
        );
    }

    /**
     * Stores the page to return to after login. A location that isn't a path on this site is ignored, as a missing one is.
     *
     * @param ?string $location As Request gives it, already decoded
     */
    public function storePreLoginLocation(?string $location): void
    {
        $url = SafeUrl::parseLocalPath($location ?? '');

        if (!$url instanceof Success) {
            return;
        }

        $this->session->put(self::SESSION_KEY_PRE_LOGIN_LOCATION, $url->value->address);
    }

    /**
     * The page to return to after login: the stored one, or the home page.
     */
    public function getPreLoginLocation(): SafeUrl
    {
        $location = $this->session->get(self::SESSION_KEY_PRE_LOGIN_LOCATION);

        // Checked again, as a session from before locations were checked may hold any address
        $url = SafeUrl::parseLocalPath(is_string($location) ? $location : '');

        return $url instanceof Success ? $url->value : SafeUrl::fromLiteral('/');
    }

    /**
     * @return ?non-empty-string
     */
    private static function nonEmptyString(mixed $value): ?string
    {
        return is_string($value) && $value !== ''
            ? $value
            : null;
    }

    /**
     * The token that Discord gives for the code, or null, once logged, when it gives none.
     *
     * @param non-empty-string $route
     */
    private function discordAccessToken(#[SensitiveParameter] string $code, string $route): ?string
    {
        $redirectUrl = $this->appUrl . $route;

        $tokenResponse = $this->httpClient->postFormForJson(
            self::DISCORD_TOKEN_URL,
            [
                'Content-Type: application/x-www-form-urlencoded',
            ],
            [
                'code'          => $code,
                'client_id'     => $this->config['discordClientId'],
                'client_secret' => $this->config['discordClientSecret'],
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => $redirectUrl,
            ],
        );

        // Example response
        // '{"token_type": "Bearer", "access_token": "9NMkr6e5xNe1xqX4dMIBr74YK2aApt", "expires_in": 604800, "refresh_token": "DSobFDZggcq9ZsWbOJbeAUthfPSkBj", "scope": "email identify"}'

        /**
         * array{
         *      token_type: string,
         *      access_token: string,
         *      expires_in: int,
         *      refresh_token: string,
         *      scope: string,
         * } $result
         */

        if ($tokenResponse instanceof Failure) {
            Log::errorWithValue(
                'Failed getting token',
                [
                    'code'          => $code,
                    'redirect_uri'  => $redirectUrl,
                ],
            );
            return null;
        }

        $accessToken = $tokenResponse->value['access_token'] ?? null;

        if (!is_string($accessToken)) {
            Log::errorWithValue('`access_token` invalid', $tokenResponse->value);
            return null;
        }

        return $accessToken;
    }

    /**
     * @param non-empty-string $email
     * @param ?non-empty-string $name
     * @param ?non-empty-string $pictureUrl
     */
    private function handleLogin(string $email, ?string $name, ?string $pictureUrl): void
    {
        $appUser = $this->appUserRepository->findByEmail($email);

        // Existing user
        if ($appUser instanceof AppUser) {
            $id = $appUser->id;

            $pictureFilename = $this->appUserPictureService->updateIfChanged(
                $id,
                $appUser->picture,
                $pictureUrl,
                $email,
            );

            // New user
        } else {
            $pictureFilename = $pictureUrl !== null
                ? $this->appUserPictureService->save($pictureUrl, $email)
                : null;

            $id = $this->appUserRepository->save($email, $name, $pictureFilename);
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

    private function validateCode(#[SensitiveParameter] mixed $code): bool
    {
        if (!is_string($code) || $code === '') {
            Log::errorWithValue('`code` invalid', $code);
            return false;
        }

        return true;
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
