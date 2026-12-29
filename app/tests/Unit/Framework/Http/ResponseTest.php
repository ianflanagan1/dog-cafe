<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Http;

use App\Framework\Errors\ErrorCode;
use App\Framework\Http\Response;
use App\Towns\TownCookie;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpServer\CookieTransport;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\TownBuilder;

final class ResponseTest extends TestCase
{
    public function test_json_wraps_content_in_data(): void
    {
        $response = Response::json(status: 201, content: ['a' => 1]);

        $this->assertSame('{"data":{"a":1}}', $response->body);
        $this->assertSame(201, $response->status);
        $this->assertSame('application/json; charset=utf-8', $response->headers['content-type']);
    }

    public function test_html_sends_the_markup_as_utf_8_html(): void
    {
        $response = Response::html(
            status: 200,
            html: SafeHtml::fill('<b>{name}</b>', ['name' => '&']),
        );

        $this->assertSame(200, $response->status);
        $this->assertSame(['content-type' => 'text/html; charset=utf-8'], $response->headers);
        $this->assertSame('<b>&amp;</b>', $response->body);
    }

    public function test_json_error_wraps_errors_in_data(): void
    {
        $response = Response::jsonError(status: 404, errorCode: ErrorCode::ItemNotFound);

        $this->assertSame(404, $response->status);
        $this->assertSame('{"data":{"errors":[{"code":5,"message":"Item not found"}]}}', $response->body);
    }

    public function test_redirect_sets_location(): void
    {
        $response = Response::redirect(status: 303, url: SafeUrl::fromLiteral('/login'));

        $this->assertSame(303, $response->status);
        $this->assertSame(['location' => '/login'], $response->headers);
        $this->assertSame('', $response->body);
    }

    public function test_no_content(): void
    {
        $response = Response::noContent();

        $this->assertSame(204, $response->status);
        $this->assertSame('', $response->body);
    }

    public function test_each_cookie_it_is_given_is_kept(): void
    {
        $townCookie = new TownCookie(CookieTransport::HttpsOnly);
        $bath = $townCookie->holding(TownBuilder::named(id: 2, name: 'Bath')->build());
        $york = $townCookie->holding(TownBuilder::named(id: 3, name: 'York')->build());

        $this->assertSame(
            [$bath, $york],
            Response::noContent()->withCookie($bath)->withCookie($york)->cookies,
        );
        $this->assertSame([], Response::noContent()->cookies);
    }

    public function test_with_header_returns_new_instance_with_lowercase_name(): void
    {
        $response = Response::noContent();
        $modified = $response->withHeader('Cache-Control', 'no-store');

        $this->assertSame([], $response->headers);
        $this->assertSame(['cache-control' => 'no-store'], $modified->headers);
        $this->assertSame(204, $modified->status);
    }
}
