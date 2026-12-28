<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Framework\Database\GenericRepository;
use App\Framework\HttpClient\HttpClientError;
use App\Framework\HttpClient\HttpClientInterface;
use App\Framework\Session\Auth;
use App\Framework\Session\LoginState;
use App\Framework\Support\File;
use App\Framework\Support\Image;
use App\Repositories\AppUserRepository;
use App\Repositories\FavouriteRepository;
use App\Services\AppUserPictureService;
use App\Services\LoginService;
use App\Session\FavouriteSessionStore;
use Closure;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use League\Flysystem\FilesystemOperator;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;
use Tests\Fakes\UnconnectedDatabase;
use Uri\Rfc3986\Uri;

final class LoginServiceTest extends TestCase
{
    private LoginService $loginService;

    private ArraySession $arraySession;

    private Stub&HttpClientInterface $httpClient;

    #[Override]
    protected function setUp(): void
    {
        $this->arraySession = new ArraySession();
        $database = UnconnectedDatabase::create();
        $this->httpClient = self::createStub(HttpClientInterface::class);
        $appUserRepository = new AppUserRepository($database, new GenericRepository($database));
        $auth = new Auth($this->arraySession);
        $file = new File($this->httpClient);

        $this->loginService = new LoginService(
            [
                'googleClientId'        => 'google-client',
                'googleClientSecret'    => 'google-secret',
                'discordClientId'       => 'discord-client',
                'discordClientSecret'   => 'discord-secret',
            ],
            $appUserRepository,
            $this->arraySession,
            new FavouriteSessionStore($this->arraySession, new FavouriteRepository($database), $auth),
            new AppUserPictureService(
                $appUserRepository,
                self::createStub(FilesystemOperator::class),
                new Image($file),
                $file,
            ),
            $auth,
            $this->httpClient,
            'https://example.com',
        );
    }

    /**
     * @return Iterator<non-empty-string, array{Closure(LoginService): SafeUrl, non-empty-string, non-empty-string}>
     */
    public static function providers(): Iterator
    {
        yield 'Google' => [static fn (LoginService $loginService): SafeUrl => $loginService->getLoginUrlGoogle(
            '/redirect-login',
            'a-state-token',
        ), 'accounts.google.com', 'google-client'];
        yield 'Discord' => [static fn (LoginService $loginService): SafeUrl => $loginService->getLoginUrlDiscord(
            '/redirect-login',
            'a-state-token',
        ), 'discord.com', 'discord-client'];
    }

    /**
     * @return Iterator<non-empty-string, array{Success<array<mixed>>|Failure<HttpClientError>, Success<array<mixed>>|Failure<HttpClientError>}>
     */
    public static function discordAnswersThatNameNobody(): Iterator
    {
        $token = Success::of(['access_token' => 'token']);

        yield 'no token' => [Failure::of(HttpClientError::RequestFailed), Success::of(
            ['id' => '1', 'email' => 'me@example.com'],
        )];
        yield 'a token of the wrong type' => [Success::of(['access_token' => 5]), Success::of(
            ['id' => '1', 'email' => 'me@example.com'],
        )];
        yield 'no user' => [$token, Failure::of(HttpClientError::RequestFailed)];
        yield 'a user without an id' => [$token, Success::of(['email' => 'me@example.com'])];
        yield 'a user without an email' => [$token, Success::of(['id' => '1', 'email' => ''])];
    }

    /**
     * @param Success<array<mixed>>|Failure<HttpClientError> $tokenAnswer
     * @param Success<array<mixed>>|Failure<HttpClientError> $userAnswer
     */
    #[DataProvider('discordAnswersThatNameNobody')]
    public function test_nobody_is_logged_in_when_discord_names_nobody(Success|Failure $tokenAnswer, Success|Failure $userAnswer): void
    {
        $this->httpClient->method('postFormForJson')->willReturn($tokenAnswer);
        $this->httpClient->method('getJson')->willReturn($userAnswer);

        $this->loginService->processLoginDiscord('a-code', '/redirect-login');

        $this->assertSame(LoginState::LoggedOut, new Auth($this->arraySession)->loginState());
    }

    public function test_a_user_discord_names_is_looked_up(): void
    {
        $this->httpClient->method('postFormForJson')->willReturn(Success::of(['access_token' => 'token']));
        $this->httpClient->method('getJson')->willReturn(Success::of(['id' => '1', 'email' => 'me@example.com']));

        $this->expectException(LogicException::class);

        $this->loginService->processLoginDiscord('a-code', '/redirect-login');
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
