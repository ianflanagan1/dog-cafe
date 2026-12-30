<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use IanFlanagan\PhpHttpMessages\HttpMethod;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\VisitedSite;
use Tests\Fixtures\Headers;
use Tests\Fixtures\Requests;

final class AccountManagementControllerTest extends TestCase
{
    private VisitedSite $visitedSite;

    #[Override]
    protected function setUp(): void
    {
        $this->visitedSite = VisitedSite::open();
    }

    /**
     * @return Iterator<non-empty-string, array{HttpMethod, non-empty-string, non-empty-string}>
     */
    public static function forms(): Iterator
    {
        yield 'logging out' => [HttpMethod::Post, '/logout', 'logout_form_token'];
        yield 'deleting the account' => [HttpMethod::Delete, '/account', 'delete_form_token'];
    }

    public function test_the_settings_page_has_a_token_for_each_of_its_forms(): void
    {
        $this->assertGreaterThan(0, $this->visitedSite->logIn());

        $body = $this->visitedSite->answer(Requests::get(target: '/settings', headers: []))->body;

        $this->assertStringContainsString(
            'name="logout_form_token" value="' . $this->visitedSite->formToken() . '"',
            $body,
        );
        $this->assertStringContainsString(
            'name="delete_form_token" value="' . $this->visitedSite->formToken() . '"',
            $body,
        );
    }

    /**
     * @param non-empty-string $tokenName
     */
    #[DataProvider('forms')]
    public function test_each_form_of_the_settings_page_ends_the_login(HttpMethod $httpMethod, string $path, string $tokenName): void
    {
        $this->assertGreaterThan(0, $this->visitedSite->logIn());

        $webResponse = $this->visitedSite->answer(Requests::form(
            httpMethod: $httpMethod,
            target: $path,
            fields: [$tokenName => $this->visitedSite->formToken()],
        ));

        $this->assertContains(
            $webResponse->status,
            [204, 303],
        );
        $this->assertStringContainsString(
            'Max-Age=0',
            Headers::first($webResponse, 'set-cookie') ?? '',
        );
        $this->assertNull($this->visitedSite->userId());
    }

    /**
     * @param non-empty-string $tokenName
     */
    #[DataProvider('forms')]
    public function test_a_form_that_another_site_sent_in_a_users_name_is_refused(HttpMethod $httpMethod, string $path, string $tokenName): void
    {
        $id = $this->visitedSite->logIn();

        $this->assertSame(
            403,
            $this->visitedSite->answer(Requests::form(
                httpMethod: $httpMethod,
                target: $path,
                fields: [$tokenName => 'forged'],
            ))->status,
        );
        $this->assertSame(
            403,
            $this->visitedSite->answer(Requests::of(
                httpMethod: $httpMethod,
                target: $path,
                headers: [],
                body: '',
            ))->status,
        );
        $this->assertSame($id, $this->visitedSite->userId());
    }

    public function test_a_visitor_who_submits_a_form_for_users_logs_in_without_returning_to_its_address(): void
    {
        $logout = $this->visitedSite->answer(Requests::form(
            httpMethod: HttpMethod::Post,
            target: '/logout',
            fields: [],
        ));
        $deletion = $this->visitedSite->answer(Requests::form(
            httpMethod: HttpMethod::Delete,
            target: '/account',
            fields: [],
        ));

        $this->assertSame(302, $logout->status);
        $this->assertSame(
            '/login',
            Headers::first($logout, 'location'),
        );
        $this->assertSame(302, $deletion->status);
        $this->assertSame(
            '/login',
            Headers::first($deletion, 'location'),
        );
    }

    public function test_a_visitor_to_the_settings_page_logs_in_first(): void
    {
        $this->assertSame(
            '/login?location=%2Fsettings',
            Headers::first(
                webResponse: $this->visitedSite->answer(Requests::get(target: '/settings', headers: [])),
                name: 'location',
            ),
        );
    }

    public function test_a_visitor_asking_for_json_is_not_sent_to_the_login_page(): void
    {
        $webResponse = $this->visitedSite->answer(Requests::get('/settings', ['accept' => 'application/json']));

        $this->assertSame(401, $webResponse->status);
        $this->assertNull(Headers::first($webResponse, 'location'));
    }
}
