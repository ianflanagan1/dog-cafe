<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\View;

use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use App\Framework\View\ViewRenderer;
use App\Views\DogCafeSite;
use App\Views\LoginPage;
use App\Views\SettingsPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\Browser;
use Tests\Fixtures\Headers;

final class ViewRendererTest extends TestCase
{
    private const string MANIFEST_PATH = __DIR__ . '/../../../Fixtures/View/manifest.json';

    public function test_a_page_is_an_html_response_with_the_given_status(): void
    {
        $response = $this->viewRenderer(new Auth(Browser::withoutCookies()->request()), self::MANIFEST_PATH)->render(
            responseStatus: ResponseStatus::Created,
            page: $this->page(),
        );

        $this->assertSame(201, $response->status);
        $this->assertSame(
            'text/html; charset=utf-8',
            Headers::first($response, 'content-type'),
        );
        $this->assertStringContainsString('<title>Login</title>', $response->body);
    }

    public function test_the_pages_own_stylesheet_and_script_are_loaded(): void
    {
        $response = $this->viewRenderer(new Auth(Browser::withoutCookies()->request()), self::MANIFEST_PATH)->render(
            responseStatus: ResponseStatus::Ok,
            page: $this->page(),
        );

        $this->assertStringContainsString(
            '<link rel="stylesheet" href="/build/assets/login-a1.css">' . "\n" . '<script type="module" src="/build/assets/login-b2.js"></script>' . "\n",
            $response->body,
        );
    }

    public function test_a_logged_in_users_picture_is_linked_from_media_storage(): void
    {
        $browser = Browser::withoutCookies();
        $browser->receive(new Auth($browser->request())->login(id: 1, picture: 'me.jpg'));
        $auth = new Auth($browser->request());

        $response = $this->viewRenderer($auth, self::MANIFEST_PATH)->render(ResponseStatus::Ok, $this->page());

        $this->assertStringContainsString('src="/media/user/me.jpg"', $response->body);
    }

    public function test_an_error_is_the_sites_error_page_with_the_errors_status(): void
    {
        $response = $this->viewRenderer(new Auth(Browser::withoutCookies()->request()), self::MANIFEST_PATH)->error(
            ResponseStatus::NotFound,
        );

        $this->assertSame(404, $response->status);
        $this->assertStringContainsString('<title>404</title>', $response->body);
    }

    public function test_a_missing_manifest_is_refused(): void
    {
        $viewRenderer = $this->viewRenderer(new Auth(Browser::withoutCookies()->request()), __DIR__ . '/missing.json');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No Vite manifest at ' . __DIR__ . '/missing.json: build the frontend');

        self::fail('It gave ' . get_debug_type($viewRenderer->render(ResponseStatus::Ok, $this->page())));
    }

    public function test_a_manifest_that_is_not_vites_is_refused(): void
    {
        $viewRenderer = $this->viewRenderer(new Auth(Browser::withoutCookies()->request()), __FILE__);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Not a Vite manifest: ' . __FILE__ . ': NotAJsonObject');

        self::fail('It gave ' . get_debug_type($viewRenderer->render(ResponseStatus::Ok, $this->page())));
    }

    public function test_a_page_the_frontend_build_has_no_files_for_is_refused(): void
    {
        $viewRenderer = $this->viewRenderer(new Auth(Browser::withoutCookies()->request()), self::MANIFEST_PATH);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No Vite entry for css/pages/settings.css: is the frontend built?');

        self::fail(
            'It gave ' . get_debug_type($viewRenderer->render(
                responseStatus: ResponseStatus::Ok,
                page: new SettingsPage('a-token', 'another-token'),
            )),
        );
    }

    private function page(): LoginPage
    {
        return new LoginPage(
            urlGoogle: SafeUrl::fromLiteral('https://google.example'),
            urlDiscord: SafeUrl::fromLiteral('https://discord.example'),
            loginProviderError: null,
        );
    }

    /**
     * @param non-empty-string $manifestPath
     */
    private function viewRenderer(Auth $auth, string $manifestPath): ViewRenderer
    {
        return new ViewRenderer(
            auth: $auth,
            mediaUrl: new MediaUrl('/media'),
            site: new DogCafeSite(),
            localFiles: new LocalFiles(),
            assetManifestPath: $manifestPath,
        );
    }
}
