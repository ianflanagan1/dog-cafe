<?php

declare(strict_types=1);

namespace Tests\Integration\Login;

use App\JsonApi\JsonApi;
use App\Login\AccessTokens;
use App\Login\DiscordLogin;
use App\Login\GoogleLogin;
use App\Login\LoginProvider;
use App\Login\LoginProviderError;
use Closure;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Integration\TestWebServer;

/**
 * What the login with each provider does with the provider's answers.
 */
#[Group('integration')]
final class LoginProviderTest extends TestCase
{
    private const string TOKEN = '{"access_token":"abc"}';

    /** What either provider says of a user, whose name here is what the request was authorized with */
    private const string USER = <<<'JSON'
        {"id":"7","email":"rex@dogs.test","verified":true,"verified_email":true,"name":"Google {authorization}","global_name":"Discord {authorization}"}
        JSON;

    /**
     * @return Iterator<non-empty-string, array{Closure(JsonApi, AccessTokens, string): LoginProvider}>
     */
    public static function providers(): Iterator
    {
        yield 'Google' => [self::google()];
        yield 'Discord' => [self::discord()];
    }

    /**
     * @return Iterator<non-empty-string, array{Closure(JsonApi, AccessTokens, string): LoginProvider, string}>
     */
    public static function providersWithTheNameTheyGive(): Iterator
    {
        yield 'Google' => [self::google(), 'Google Bearer abc'];
        yield 'Discord' => [self::discord(), 'Discord Bearer abc'];
    }

    /**
     * @param Closure(JsonApi, AccessTokens, string): LoginProvider $provider
     */
    #[DataProvider('providersWithTheNameTheyGive')]
    public function test_the_token_for_a_code_gives_the_account(Closure $provider, string $name): void
    {
        $result = $this->loginProvider(
            provider: $provider,
            tokenUrl: TestWebServer::answering(status: 200, body: self::TOKEN),
            userUrl: TestWebServer::answering(status: 200, body: self::USER),
        )->account('code', 'https://dogs.test/login');

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame('rex@dogs.test', $result->value->email);
        $this->assertSame($name, $result->value->name);
    }

    /**
     * @param Closure(JsonApi, AccessTokens, string): LoginProvider $provider
     */
    #[DataProvider('providers')]
    public function test_there_is_no_account_without_a_token(Closure $provider): void
    {
        $result = $this->loginProvider(
            provider: $provider,
            tokenUrl: TestWebServer::answering(status: 200, body: '{}'),
            userUrl: TestWebServer::answering(status: 200, body: self::USER),
        )->account('code', 'https://dogs.test/login');

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(LoginProviderError::NoAccessToken, $result->error);
    }

    /**
     * @param Closure(JsonApi, AccessTokens, string): LoginProvider $provider
     */
    #[DataProvider('providers')]
    public function test_there_is_no_account_when_the_provider_refuses_the_token(Closure $provider): void
    {
        $result = $this->loginProvider(
            provider: $provider,
            tokenUrl: TestWebServer::answering(status: 200, body: self::TOKEN),
            userUrl: TestWebServer::answering(status: 401, body: self::USER),
        )->account('code', 'https://dogs.test/login');

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(LoginProviderError::NoAnswer, $result->error);
    }

    /**
     * @return Closure(JsonApi, AccessTokens, string): LoginProvider
     */
    private static function google(): Closure
    {
        return static fn (JsonApi $jsonApi, AccessTokens $accessTokens, string $userUrl): LoginProvider => new GoogleLogin(
            jsonApi: $jsonApi,
            accessTokens: $accessTokens,
            userUrl: $userUrl,
        );
    }

    /**
     * @return Closure(JsonApi, AccessTokens, string): LoginProvider
     */
    private static function discord(): Closure
    {
        return static fn (JsonApi $jsonApi, AccessTokens $accessTokens, string $userUrl): LoginProvider => new DiscordLogin(
            jsonApi: $jsonApi,
            accessTokens: $accessTokens,
            userUrl: $userUrl,
        );
    }

    /**
     * @param Closure(JsonApi, AccessTokens, string): LoginProvider $provider
     * @param non-empty-string $tokenUrl
     */
    private function loginProvider(Closure $provider, string $tokenUrl, string $userUrl): LoginProvider
    {
        $jsonApi = TestWebServer::jsonApi(new FakeLog());

        return $provider(
            $jsonApi,
            new AccessTokens(
                jsonApi: $jsonApi,
                tokenUrl: $tokenUrl,
                clientId: 'app',
                clientSecret: 'hush',
            ),
            $userUrl,
        );
    }
}
