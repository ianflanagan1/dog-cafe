<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Framework\Database\GenericRepository;
use App\Framework\Session\Auth;
use App\Framework\Session\LoginState;
use App\Login\LoginProviderError;
use App\Login\ProviderAccount;
use App\Repositories\AppUserRepository;
use App\Repositories\FavouriteRepository;
use App\Services\AppUserPictureService;
use App\Services\LoginService;
use App\Session\FavouriteSessionStore;
use Closure;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpResultType\Failure;
use Iterator;
use League\Flysystem\FilesystemOperator;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;
use Tests\Fakes\FakeLoginProvider;
use Tests\Fakes\FakePictureDownloads;
use Tests\Fakes\UnconnectedDatabase;
use Uri\Rfc3986\Uri;

final class LoginServiceTest extends TestCase
{
    private LoginService $loginService;

    private ArraySession $arraySession;

    private FakeLog $fakeLog;

    #[Override]
    protected function setUp(): void
    {
        $this->arraySession = new ArraySession();
        $this->fakeLog = new FakeLog();
        $database = UnconnectedDatabase::create();
        $appUserRepository = new AppUserRepository($database, new GenericRepository($database));
        $auth = new Auth($this->arraySession);

        $this->loginService = new LoginService(
            config: [
                'googleClientId'        => 'google-client',
                'discordClientId'       => 'discord-client',
            ],
            appUserRepository: $appUserRepository,
            session: $this->arraySession,
            favouriteSessionStore: new FavouriteSessionStore(
                session: $this->arraySession,
                favouriteRepository: new FavouriteRepository($database),
                auth: $auth,
            ),
            appUserPictureService: new AppUserPictureService(
                appUserRepository: $appUserRepository,
                filesystemOperator: self::createStub(FilesystemOperator::class),
                pictureDownloads: new FakePictureDownloads([]),
                log: $this->fakeLog,
            ),
            auth: $auth,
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
     * @return Iterator<non-empty-string, array{mixed, LoginProviderError}>
     */
    public static function codesOfNobody(): Iterator
    {
        yield 'a code the provider does not know' => ['another-code', LoginProviderError::NoAnswer];
        yield 'an empty code' => ['', LoginProviderError::NoCode];
        yield 'a list of codes' => [['google-code', 'discord-code'], LoginProviderError::NoCode];
        yield 'no code' => [null, LoginProviderError::NoCode];
    }

    #[DataProvider('codesOfNobody')]
    public function test_nobody_is_logged_in_by_a_code_of_nobody(mixed $code, LoginProviderError $loginProviderError): void
    {
        foreach ([
            $this->loginService->processLoginGoogle($code, '/redirect-login'),
            $this->loginService->processLoginDiscord($code, '/redirect-login'),
        ] as $result) {
            $this->assertInstanceOf(Failure::class, $result);
            $this->assertSame($loginProviderError, $result->error);
        }

        $this->assertSame(LoginState::LoggedOut, new Auth($this->arraySession)->loginState());
    }

    #[DataProvider('codesOfNobody')]
    public function test_a_failed_login_is_logged_with_its_reason_and_without_its_code(mixed $code, LoginProviderError $loginProviderError): void
    {
        $this->assertInstanceOf(
            Failure::class,
            $this->loginService->processLoginGoogle($code, '/redirect-login'),
        );

        $this->assertCount(1, $this->fakeLog->events);
        $this->assertSame('A login failed', $this->fakeLog->events[0]->message);
        $this->assertSame(['error' => $loginProviderError->name], $this->fakeLog->events[0]->fields);
    }

    public function test_a_user_google_names_is_looked_up(): void
    {
        $this->expectException(LogicException::class);

        self::fail('It gave ' . $this->loginService->processLoginGoogle('google-code', '/redirect-login')::class);
    }

    public function test_a_user_discord_names_is_looked_up(): void
    {
        $this->expectException(LogicException::class);

        self::fail('It gave ' . $this->loginService->processLoginDiscord('discord-code', '/redirect-login')::class);
    }

    #[DataProvider('providers')]
    public function test_a_login_url_carries_the_given_state(Closure $loginUrl, string $host, string $clientId): void
    {
        $query = $this->loginUrlQuery($loginUrl, $host);

        $this->assertSame('a-state-token', $query['state'] ?? null);
    }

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

        $uri = new Uri($url->address);

        $this->assertSame('https', $uri->getScheme());
        $this->assertSame($host, $uri->getHost());

        parse_str($uri->getQuery() ?? '', $query);

        return $query;
    }
}
