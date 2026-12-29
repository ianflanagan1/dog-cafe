<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Routing;

use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Media\MediaUrl;
use App\Framework\Routing\RouteExceptionHandler;
use App\Framework\Session\Auth;
use App\Framework\Session\UnauthenticatedException;
use App\Framework\Session\VisitorResponse;
use App\Framework\View\ViewRenderer;
use App\Views\DogCafeSite;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpLog\FakeLog;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;

final class RouteExceptionHandlerTest extends TestCase
{
    private const string MANIFEST_PATH = __DIR__ . '/../../../Fixtures/View/manifest.json';

    public function test_a_visitor_to_a_page_for_users_logs_in_and_returns_to_its_exact_address(): void
    {
        $response = $this->visitorsResponse(
            method: HttpMethod::GET,
            target: '/favs?page=2&open_now=',
            headers: [],
        );

        $this->assertSame(302, $response->status);
        $this->assertSame(['location' => '/login?location=%2Ffavs%3Fpage%3D2%26open_now%3D'], $response->headers);
    }

    public function test_a_visitor_who_submits_a_form_for_users_logs_in_without_returning_to_its_address(): void
    {
        $response = $this->visitorsResponse(
            method: HttpMethod::POST,
            target: '/logout',
            headers: [],
        );

        $this->assertSame(302, $response->status);
        $this->assertSame(['location' => '/login'], $response->headers);
    }

    public function test_a_visitor_asking_for_json_is_not_sent_to_the_login_page(): void
    {
        $response = $this->visitorsResponse(
            method: HttpMethod::GET,
            target: '/settings',
            headers: ['accept' => 'application/json'],
        );

        $this->assertSame(401, $response->status);
        $this->assertArrayNotHasKey('location', $response->headers);
    }

    /**
     * @param non-empty-string $target
     * @param array<string, string> $headers
     */
    private function visitorsResponse(HttpMethod $method, string $target, array $headers): Response
    {
        $routeExceptionHandler = new RouteExceptionHandler(
            viewRenderer: new ViewRenderer(
                auth: new Auth(Browser::withoutCookies()->request()),
                mediaUrl: new MediaUrl('/media'),
                site: new DogCafeSite(),
                localFiles: new LocalFiles(),
                assetManifestPath: self::MANIFEST_PATH,
            ),
            log: new FakeLog(),
        );

        return $routeExceptionHandler->handle(
            throwable: new UnauthenticatedException(VisitorResponse::LoginPage),
            request: new Request(
                method: $method,
                target: $target,
                query: [],
                parsedBody: [],
                headers: $headers,
                serverParams: [],
            ),
        );
    }
}
