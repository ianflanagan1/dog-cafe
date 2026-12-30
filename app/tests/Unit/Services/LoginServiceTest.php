<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Framework\Session\Auth;
use App\Framework\Session\LoginState;
use App\Login\LoginProviderError;
use App\Login\ProviderAccount;
use App\Services\AppUserPictureService;
use App\Services\LoginService;
use App\Users\AppUser;
use Closure;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Iterator;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;
use Tests\Fakes\FakeAppUsers;
use Tests\Fakes\FakeLoginProvider;
use Tests\Fakes\FakePictureDownloads;
use Uri\Rfc3986\Uri;

final class LoginServiceTest extends TestCase
{
    private LoginService $loginService;

    private Browser $browser;

    private FakeLog $fakeLog;

    private FakeAppUsers $fakeAppUsers;

    #[Override]
    protected function setUp(): void
    {
        $this->browser = Browser::withoutCookies();
        $this->fakeLog = new FakeLog();
        $this->fakeAppUsers = new FakeAppUsers();

        $this->loginService = new LoginService(
            googleClientId: 'google-client',
            discordClientId: 'discord-client',
            appUsers: $this->fakeAppUsers,
            appUserPictureService: new AppUserPictureService(
                appUsers: $this->fakeAppUsers,
                filesystemOperator: new Filesystem(new LocalFilesystemAdapter(location: __DIR__ . '/no-pictures', lazyRootCreation: true)),
                pictureDownloads: new FakePictureDownloads([]),
                log: $this->fakeLog,
            ),
            auth: new Auth($this->browser->request()),
            google: new FakeLoginProvider(
                code: 'google-code',
                redirectUrl: 'https://example.com/redirect-login',
                answer: ProviderAccount::fromGoogleUser(['email' => 'me@example.com', 'verified_email' => true]),
            ),
            discord: new FakeLoginProvider(
                code: 'discord-code',
                redirectUrl: 'https://example.com/redirect-login',
                answer: ProviderAccount::fromDiscordUser(['id' => '1', 'email' => 'me@example.com', 'verified' => true]),
            ),
            appUrl: 'https://example.com',
            log: $this->fakeLog,
        );
    }

    /**
     * @return Iterator<non-empty-string, array{Closure(LoginService): SafeUrl, non-empty-string, non-empty-string}>
     */
    public static function providers(): Iterator
    {
        yield 'Google' => [static fn (LoginService $loginService): SafeUrl => $loginService->getLoginUrlGoogle(
            route: '/redirect-login',
            state: 'a-state-token',
        ), 'accounts.google.com', 'google-client'];
        yield 'Discord' => [static fn (LoginService $loginService): SafeUrl => $loginService->getLoginUrlDiscord(
            route: '/redirect-login',
            state: 'a-state-token',
        ), 'discord.com', 'discord-client'];
    }

    /**
     * @return Iterator<non-empty-string, array{string, LoginProviderError}>
     */
    public static function codesOfNobody(): Iterator
    {
        yield 'a code the provider does not know' => ['another-code', LoginProviderError::NoAnswer];
        yield 'an empty code' => ['', LoginProviderError::NoCode];
    }

    /**
     * @return Iterator<non-empty-string, array{Closure(LoginService): (Success<Cookie>|Failure<LoginProviderError>)}>
     */
    public static function logins(): Iterator
    {
        yield 'Google' => [static fn (LoginService $loginService): Success|Failure => $loginService->processLoginGoogle(
            code: 'google-code',
            route: '/redirect-login',
        )];
        yield 'Discord' => [static fn (LoginService $loginService): Success|Failure => $loginService->processLoginDiscord(
            code: 'discord-code',
            route: '/redirect-login',
        )];
    }

    #[DataProvider('codesOfNobody')]
    public function test_nobody_is_logged_in_by_a_code_of_nobody(string $code, LoginProviderError $loginProviderError): void
    {
        foreach ([
            $this->loginService->processLoginGoogle($code, '/redirect-login'),
            $this->loginService->processLoginDiscord($code, '/redirect-login'),
        ] as $result) {
            $this->assertInstanceOf(Failure::class, $result);
            $this->assertSame($loginProviderError, $result->error);
        }

        $this->assertSame(LoginState::LoggedOut, new Auth($this->browser->request())->loginState());
    }

    #[DataProvider('codesOfNobody')]
    public function test_a_failed_login_is_logged_with_its_reason_and_without_its_code(string $code, LoginProviderError $loginProviderError): void
    {
        $this->assertInstanceOf(
            Failure::class,
            $this->loginService->processLoginGoogle($code, '/redirect-login'),
        );

        $events = ImmutableList::fromArray($this->fakeLog->events);
        $this->assertSame(
            ['A login failed'],
            $events->map(static fn (LogEvent $logEvent): string => $logEvent->message)->items,
        );
        $this->assertSame(
            [['error' => $loginProviderError->name]],
            $events->map(static fn (LogEvent $logEvent): array => $logEvent->fields)->items,
        );
    }

    /**
     * @param Closure(LoginService): (Success<Cookie>|Failure<LoginProviderError>) $login
     */
    #[DataProvider('logins')]
    public function test_someone_new_is_given_an_account_and_logged_in_as_its_user(Closure $login): void
    {
        $result = $login($this->loginService);
        $this->assertInstanceOf(Success::class, $result);
        $this->browser->receive($result->value);

        $appUser = $this->fakeAppUsers->findByEmail('me@example.com');
        $this->assertInstanceOf(AppUser::class, $appUser);
        $this->assertSame($appUser->id, new Auth($this->browser->request())->id());
    }

    /**
     * @param Closure(LoginService): (Success<Cookie>|Failure<LoginProviderError>) $login
     */
    #[DataProvider('logins')]
    public function test_someone_with_an_account_is_logged_in_as_its_user(Closure $login): void
    {
        $this->assertSame(
            1,
            $this->fakeAppUsers->add(
                email: 'other@example.com',
                name: null,
                picture: null,
            ),
        );
        $this->assertSame(
            2,
            $this->fakeAppUsers->add(
                email: 'me@example.com',
                name: null,
                picture: null,
            ),
        );

        $result = $login($this->loginService);
        $this->assertInstanceOf(Success::class, $result);
        $this->browser->receive($result->value);

        $this->assertSame(2, new Auth($this->browser->request())->id());
    }

    /**
     * @param Closure(LoginService): SafeUrl $loginUrl
     */
    #[DataProvider('providers')]
    public function test_a_login_url_carries_the_given_state(Closure $loginUrl, string $host, string $clientId): void
    {
        $query = $this->loginUrlQuery($loginUrl, $host);

        $this->assertSame('a-state-token', $query['state'] ?? null);
    }

    /**
     * @param Closure(LoginService): SafeUrl $loginUrl
     */
    #[DataProvider('providers')]
    public function test_a_login_url_carries_the_client_id_and_a_redirect_uri_under_the_app_url(Closure $loginUrl, string $host, string $clientId): void
    {
        $query = $this->loginUrlQuery($loginUrl, $host);

        $this->assertSame($clientId, $query['client_id'] ?? null);
        $this->assertSame('https://example.com/redirect-login', $query['redirect_uri'] ?? null);
        $this->assertSame('code', $query['response_type'] ?? null);
    }

    /**
     * @param Closure(LoginService): SafeUrl $loginUrl
     * @return array<mixed>
     */
    private function loginUrlQuery(Closure $loginUrl, string $host): array
    {
        $url = $loginUrl($this->loginService);

        $uri = Uri::parse($url->address);
        $this->assertInstanceOf(Uri::class, $uri);
        $this->assertSame('https', $uri->getScheme());
        $this->assertSame($host, $uri->getHost());

        parse_str($uri->getQuery() ?? '', $query);

        return $query;
    }
}
