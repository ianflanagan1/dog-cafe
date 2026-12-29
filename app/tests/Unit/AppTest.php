<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\App;
use App\Framework\Container\Container;
use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use App\Framework\Session\VisitorSession;
use App\Framework\View\ViewRenderer;
use App\Http\Website;
use App\Views\DogCafeSite;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpHttpServer\WebRequestError;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\Browser;
use Tests\Fixtures\Headers;
use Tests\Fixtures\Requests;

final class AppTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{WebRequestError, int}>
     */
    public static function unreadableRequests(): Iterator
    {
        yield 'a method no one knows' => [WebRequestError::UnknownMethod, 501];
        yield 'a broken header' => [WebRequestError::InvalidHeader, 400];
        yield 'half a body' => [WebRequestError::BodyCutShort, 400];
        yield 'a body of no stated length' => [WebRequestError::UnknownBodyLength, 411];
    }

    #[DataProvider('unreadableRequests')]
    public function test_a_request_that_cannot_be_read_is_refused(WebRequestError $webRequestError, int $status): void
    {
        $this->assertSame($status, new App(new Container([]))->respond(Failure::of($webRequestError))->status);
    }

    public function test_when_the_site_cannot_be_built_the_visitor_is_told_nothing_of_why_and_the_log_everything(): void
    {
        $visitorSession = Browser::withoutCookies()->request();
        $fakeLog = new FakeLog();

        $webResponse = $this->brokenApp($visitorSession, $fakeLog)->respond(Success::of(Requests::get(
            target: '/',
            headers: [],
        )));

        $this->assertSame(500, $webResponse->status);
        $this->assertStringContainsString('<title>500</title>', $webResponse->body);
        $this->assertStringNotContainsString('the database is down', $webResponse->body);
        $this->assertCount(1, $fakeLog->events);
    }

    public function test_the_sessions_cookie_is_sent_even_when_the_site_fails(): void
    {
        $visitorSession = Browser::withoutCookies()->request();
        $visitorSession->replace(['a' => '1']);

        $webResponse = $this->brokenApp($visitorSession, new FakeLog())->respond(Success::of(Requests::get(
            target: '/',
            headers: [],
        )));

        $this->assertStringStartsWith(
            'session=',
            Headers::first($webResponse, 'set-cookie') ?? '',
        );
    }

    private function brokenApp(VisitorSession $visitorSession, FakeLog $fakeLog): App
    {
        return new App(new Container([
            VisitorSession::class => $visitorSession,
            Log::class            => $fakeLog,
            Website::class        => static fn (): Website => throw new RuntimeException('the database is down'),
            ViewRenderer::class   => new ViewRenderer(
                auth: new Auth($visitorSession),
                mediaUrl: new MediaUrl('/media'),
                site: new DogCafeSite(),
                localFiles: new LocalFiles(),
                assetManifestPath: __DIR__ . '/../Fixtures/View/manifest.json',
            ),
        ]));
    }
}
