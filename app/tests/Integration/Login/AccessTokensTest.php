<?php

declare(strict_types=1);

namespace Tests\Integration\Login;

use App\Login\AccessTokens;
use App\Login\LoginProviderError;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Integration\TestWebServer;

#[Group('integration')]
final class AccessTokensTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{int, string, LoginProviderError}>
     */
    public static function answersWithoutAToken(): Iterator
    {
        yield 'a refusal' => [400, '{"access_token":"abc"}', LoginProviderError::NoAnswer];
        yield 'no token' => [200, '{"error":"invalid_grant"}', LoginProviderError::NoAccessToken];
        yield 'an empty token' => [200, '{"access_token":""}', LoginProviderError::NoAccessToken];
        yield 'a token that is not text' => [200, '{"access_token":1}', LoginProviderError::NoAccessToken];
    }

    public function test_a_code_is_exchanged_with_the_apps_own_credentials(): void
    {
        $result = $this->accessTokens(status: 200, body: '{"access_token":"{method} {body}"}')->forCode(
            code: 'the code',
            redirectUrl: 'https://dogs.test/login',
        );

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame(
            'POST code=the+code&client_id=app&client_secret=hush&grant_type=authorization_code'
            . '&redirect_uri=https%3A%2F%2Fdogs.test%2Flogin',
            $result->value,
        );
    }

    #[DataProvider('answersWithoutAToken')]
    public function test_any_other_answer_gives_no_token(int $status, string $body, LoginProviderError $loginProviderError): void
    {
        $result = $this->accessTokens($status, $body)->forCode('code', 'https://dogs.test/login');

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame($loginProviderError, $result->error);
    }

    private function accessTokens(int $status, string $body): AccessTokens
    {
        return new AccessTokens(
            jsonApi: TestWebServer::jsonApi(new FakeLog()),
            tokenUrl: TestWebServer::answering($status, $body),
            clientId: 'app',
            clientSecret: 'hush',
        );
    }
}
