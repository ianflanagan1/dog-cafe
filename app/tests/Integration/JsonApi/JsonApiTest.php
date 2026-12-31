<?php

declare(strict_types=1);

namespace Tests\Integration\JsonApi;

use App\JsonApi\JsonApi;
use App\JsonApi\JsonApiError;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Integration\TestWebServer;

#[Group('integration')]
final class JsonApiTest extends TestCase
{
    private const string WHAT_WAS_RECEIVED = '["{method}","{user-agent}","{authorization}","{content-type}","{body}"]';

    private FakeLog $fakeLog;

    private JsonApi $jsonApi;

    #[Override]
    protected function setUp(): void
    {
        $this->fakeLog = new FakeLog();
        $this->jsonApi = TestWebServer::jsonApi($this->fakeLog);
    }

    public function test_getting_an_address_gives_its_json(): void
    {
        $result = $this->jsonApi->get(TestWebServer::answering(status: 200, body: self::WHAT_WAS_RECEIVED));

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame(
            ['GET', 'DogCafeTests/1', '', '', ''],
            $result->value,
        );
        $this->assertSame([], $this->fakeLog->events);
    }

    public function test_an_access_token_is_sent_as_a_bearer_token(): void
    {
        $result = $this->jsonApi->getAuthorized(
            url: TestWebServer::answering(status: 200, body: self::WHAT_WAS_RECEIVED),
            accessToken: 'abc123',
        );

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame(
            ['GET', 'DogCafeTests/1', 'Bearer abc123', '', ''],
            $result->value,
        );
    }

    public function test_a_form_is_posted_url_encoded(): void
    {
        $result = $this->jsonApi->postForm(
            url: TestWebServer::answering(status: 200, body: self::WHAT_WAS_RECEIVED),
            form: ['name' => 'Bark & Brew', 'town' => 'Leith'],
        );

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame(
            ['POST', 'DogCafeTests/1', '', 'application/x-www-form-urlencoded', 'name=Bark+%26+Brew&town=Leith'],
            $result->value,
        );
    }

    public function test_an_address_that_is_not_http_is_never_asked(): void
    {
        $this->assertFailsAndLogs(
            jsonApiError: JsonApiError::RequestInvalid,
            result: $this->jsonApi->get('file:///etc/hosts'),
            message: 'An API request has an invalid URL or header',
            fields: ['url' => 'file:///etc/hosts'],
        );
    }

    public function test_an_access_token_that_no_header_can_hold_is_never_sent_or_logged(): void
    {
        $url = TestWebServer::answering(status: 200, body: '[]');

        $this->assertFailsAndLogs(
            jsonApiError: JsonApiError::RequestInvalid,
            result: $this->jsonApi->getAuthorized($url, "abc\r\nx-injected: 1"),
            message: 'An API request has an invalid URL or header',
            fields: ['url' => $url],
        );
    }

    public function test_an_address_that_nobody_answers_at_gives_no_response(): void
    {
        $result = $this->jsonApi->get(TestWebServer::NOBODY);

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(JsonApiError::NoResponse, $result->error);
        $this->assertSame(
            [[
                'level'       => LogLevel::Error,
                'message'     => 'An API gave no response',
                'url'         => TestWebServer::NOBODY,
                'givesReason' => true,
            ]],
            ImmutableList::fromArray($this->fakeLog->events)->map(static fn (LogEvent $logEvent): array => [
                'level'       => $logEvent->level,
                'message'     => $logEvent->message,
                'url'         => $logEvent->fields['url'] ?? null,
                'givesReason' => ($logEvent->fields['reason'] ?? '') !== '',
            ])->items,
        );
    }

    public function test_an_answer_that_is_not_usable_is_logged_whole(): void
    {
        $url = TestWebServer::answering(status: 400, body: '{"error":"invalid_grant"}');

        $this->assertFailsAndLogs(
            jsonApiError: JsonApiError::Refused,
            result: $this->jsonApi->get($url),
            message: 'An API gave no usable answer',
            fields: ['url' => $url, 'error' => 'Refused', 'status' => 400, 'body' => '{"error":"invalid_grant"}'],
        );
    }

    /**
     * @param Success<array<mixed>>|Failure<JsonApiError> $result
     * @param literal-string $message
     * @param array<literal-string, string|int|bool> $fields
     */
    private function assertFailsAndLogs(JsonApiError $jsonApiError, Success|Failure $result, string $message, array $fields): void
    {
        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame($jsonApiError, $result->error);
        EqualityAssertion::assertEqual(
            expected: [LogEvent::of(
                level: LogLevel::Error,
                message: $message,
                fields: $fields,
            )],
            actual: $this->fakeLog->events,
        );
    }
}
