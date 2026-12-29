<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\App;
use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use App\Framework\Session\VisitorSession;
use App\Framework\Session\VisitorSessions;
use App\Framework\View\ViewRenderer;
use App\Http\ErrorResponses;
use App\Http\Website;
use App\Views\DogCafeSite;
use Closure;
use IanFlanagan\PhpClock\FakeClock;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpHttpServer\WebRequestError;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpRandomness\SystemRandomness;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpSessions\FakeSessions;
use IanFlanagan\PhpSessions\HostOnly;
use IanFlanagan\PhpSessions\SessionCookie;
use IanFlanagan\PhpSessions\SessionLifetimes;
use Iterator;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\Instants;
use Tests\Fixtures\Headers;
use Tests\Fixtures\Requests;

final class AppTest extends TestCase
{
    private FakeLog $fakeLog;

    #[Override]
    protected function setUp(): void
    {
        $this->fakeLog = new FakeLog();
    }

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
        $app = $this->app(static fn (): Website => throw new LogicException('Not needed'));

        $this->assertSame($status, $app->respond(Failure::of($webRequestError))->status);
    }

    public function test_when_the_site_cannot_be_built_the_visitor_is_told_nothing_of_why_and_the_log_everything(): void
    {
        $app = $this->app(static fn (): Website => throw new RuntimeException('the database is down'));

        $webResponse = $app->respond(Success::of(Requests::get(target: '/', headers: [])));

        $this->assertSame(500, $webResponse->status);
        $this->assertStringContainsString('<title>500</title>', $webResponse->body);
        $this->assertStringNotContainsString('the database is down', $webResponse->body);
        $this->assertCount(1, $this->fakeLog->events);
        $this->assertNull(Headers::first($webResponse, 'set-cookie'));
    }

    public function test_the_sessions_cookie_is_sent_even_when_the_site_fails(): void
    {
        $app = $this->app(static function (VisitorSession $visitorSession): Website {
            new Auth($visitorSession)->login(id: 1, picture: null);

            throw new RuntimeException('the database is down');
        });

        $webResponse = $app->respond(Success::of(Requests::get(target: '/', headers: [])));

        $this->assertStringStartsWith(
            'session=',
            Headers::first($webResponse, 'set-cookie') ?? '',
        );
    }

    /**
     * @param Closure(VisitorSession): Website $website
     */
    private function app(Closure $website): App
    {
        $result = SessionLifetimes::parse(idleSeconds: 3600, longestSeconds: 3600);

        if (!$result instanceof Success) {
            throw new LogicException('Not lifetimes');
        }

        return new App(
            visitorSessions: new VisitorSessions(
                sessions: new FakeSessions($result->value),
                sessionCookie: SessionCookie::of(
                    name: 'session',
                    domain: HostOnly::HostOnly,
                    transport: CookieTransport::HttpsOnly,
                    lifetimes: $result->value,
                ),
                clock: new FakeClock(Instants::utc('2026-01-09 14:30:00')),
                randomness: new SystemRandomness(),
            ),
            website: $website,
            errorResponses: static fn (VisitorSession $visitorSession): ErrorResponses => new ErrorResponses(new ViewRenderer(
                auth: new Auth($visitorSession),
                mediaUrl: new MediaUrl('/media'),
                site: new DogCafeSite(),
                localFiles: new LocalFiles(),
                assetManifestPath: __DIR__ . '/../Fixtures/View/manifest.json',
            )),
            log: $this->fakeLog,
        );
    }
}
