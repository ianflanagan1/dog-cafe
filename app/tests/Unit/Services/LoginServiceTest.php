<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Framework\Database\GenericRepository;
use App\Framework\HttpClient\HttpClientInterface;
use App\Framework\Session\Auth;
use App\Framework\Support\File;
use App\Framework\Support\Image;
use App\Repositories\AppUserRepository;
use App\Repositories\FavouriteRepository;
use App\Services\AppUserPictureService;
use App\Services\LoginService;
use App\Session\FavouriteSessionStore;
use Closure;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Iterator;
use League\Flysystem\FilesystemOperator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;
use Tests\Fakes\UnconnectedDatabase;
use Uri\Rfc3986\Uri;

final class LoginServiceTest extends TestCase
{
    private LoginService $loginService;

    #[Override]
    protected function setUp(): void
    {
        $arraySession = new ArraySession();
        $database = UnconnectedDatabase::create();
        $httpClient = self::createStub(HttpClientInterface::class);
        $appUserRepository = new AppUserRepository($database, new GenericRepository($database));
        $auth = new Auth($arraySession);
        $file = new File($httpClient);

        $this->loginService = new LoginService(
            [
                'googleClientId'        => 'google-client',
                'googleClientSecret'    => 'google-secret',
                'discordClientId'       => 'discord-client',
                'discordClientSecret'   => 'discord-secret',
            ],
            $appUserRepository,
            $arraySession,
            new FavouriteSessionStore($arraySession, new FavouriteRepository($database), $auth),
            new AppUserPictureService($appUserRepository, self::createStub(FilesystemOperator::class), new Image($file), $file),
            $auth,
            $httpClient,
            'https://example.com',
        );
    }

    /**
     * @return Iterator<non-empty-string, array{Closure(LoginService): SafeUrl, non-empty-string, non-empty-string}>
     */
    public static function providers(): Iterator
    {
        yield 'Google' => [static fn (LoginService $loginService): SafeUrl => $loginService->getLoginUrlGoogle('/redirect-login', 'a-state-token'), 'accounts.google.com', 'google-client'];
        yield 'Discord' => [static fn (LoginService $loginService): SafeUrl => $loginService->getLoginUrlDiscord('/redirect-login', 'a-state-token'), 'discord.com', 'discord-client'];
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
