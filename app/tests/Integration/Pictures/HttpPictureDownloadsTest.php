<?php

declare(strict_types=1);

namespace Tests\Integration\Pictures;

use App\Pictures\HttpPictureDownloads;
use App\Pictures\Picture;
use App\Pictures\PictureError;
use App\Pictures\PictureType;
use IanFlanagan\PhpHttpClient\HttpClient;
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
final class HttpPictureDownloadsTest extends TestCase
{
    private const string GIF = "GIF89a\x01\x00\x01\x00\x00\x00\x00;";

    private FakeLog $fakeLog;

    private HttpPictureDownloads $httpPictureDownloads;

    #[Override]
    protected function setUp(): void
    {
        $this->fakeLog = new FakeLog();
        $this->httpPictureDownloads = new HttpPictureDownloads(
            httpClient: new HttpClient(),
            httpTimeout: TestWebServer::httpTimeout(),
            httpResponseLimit: TestWebServer::httpResponseLimit(),
            userAgent: TestWebServer::userAgent(),
            log: $this->fakeLog,
        );
    }

    public function test_a_picture_is_downloaded_whole(): void
    {
        $result = $this->httpPictureDownloads->download(TestWebServer::answering(
            status: 200,
            body: self::GIF . '{method} {user-agent}',
        ));

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame(self::GIF . 'GET DogCafeTests/1', $result->value->bytes);
        $this->assertSame(PictureType::Gif, $result->value->pictureType);
        $this->assertSame([], $this->fakeLog->events);
    }

    public function test_an_address_that_is_not_http_is_never_asked(): void
    {
        $this->assertFailsAndLogs(
            pictureError: PictureError::NoAnswer,
            result: $this->httpPictureDownloads->download('file:///etc/hosts'),
            message: 'A picture has an invalid URL',
            fields: ['url' => 'file:///etc/hosts'],
        );
    }

    public function test_an_address_that_nobody_answers_at_gives_no_picture(): void
    {
        $this->assertGivesNoResponse(TestWebServer::NOBODY);
    }

    public function test_a_picture_longer_than_the_limit_is_refused(): void
    {
        $this->assertGivesNoResponse(TestWebServer::answering(
            status: 200,
            body: self::GIF . str_repeat(string: 'x', times: 1_000),
        ));
    }

    public function test_a_redirect_is_not_followed(): void
    {
        $url = TestWebServer::answering(status: 302, body: self::GIF);

        $this->assertFailsAndLogs(
            pictureError: PictureError::NoAnswer,
            result: $this->httpPictureDownloads->download($url),
            message: 'A picture could not be downloaded',
            fields: ['url' => $url, 'status' => 302],
        );
    }

    public function test_an_answer_that_is_no_picture_is_refused(): void
    {
        $url = TestWebServer::answering(status: 200, body: '<html></html>');

        $this->assertFailsAndLogs(
            pictureError: PictureError::UnknownType,
            result: $this->httpPictureDownloads->download($url),
            message: 'A picture is of no kind the site keeps',
            fields: ['url' => $url],
        );
    }

    private function assertGivesNoResponse(string $url): void
    {
        $result = $this->httpPictureDownloads->download($url);

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(PictureError::NoAnswer, $result->error);
        $this->assertSame(
            [[
                'level'       => LogLevel::Error,
                'message'     => 'A picture could not be downloaded',
                'url'         => $url,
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

    /**
     * @param Success<Picture>|Failure<PictureError> $result
     * @param literal-string $message
     * @param array<literal-string, string|int|bool> $fields
     */
    private function assertFailsAndLogs(PictureError $pictureError, Success|Failure $result, string $message, array $fields): void
    {
        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame($pictureError, $result->error);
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
