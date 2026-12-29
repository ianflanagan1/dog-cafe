<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use IanFlanagan\PhpHttpMessages\HttpMethod;
use IanFlanagan\PhpHttpServer\WebResponse;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\VisitedSite;
use Tests\Fixtures\Headers;
use Tests\Fixtures\Requests;

final class SuggestControllerTest extends TestCase
{
    private VisitedSite $visitedSite;

    #[Override]
    protected function setUp(): void
    {
        $this->visitedSite = VisitedSite::open();
    }

    public function test_a_visitor_can_suggest_something_and_is_thanked_on_a_page_that_can_be_reloaded(): void
    {
        $webResponse = $this->send(suggestion: 'More cats', formToken: '');

        $this->assertSame(['nobody: More cats'], $this->visitedSite->fakeSuggestions->made);
        $this->assertSame(303, $webResponse->status);
        $this->assertSame(
            '/suggest?sent=1',
            Headers::first($webResponse, 'location'),
        );
        $this->assertStringContainsString(
            'Thank you!',
            $this->visitedSite->answer(Requests::get(target: '/suggest?sent=1', headers: []))->body,
        );
    }

    public function test_a_users_suggestion_is_theirs(): void
    {
        $id = $this->visitedSite->logIn();

        $this->assertSame(
            303,
            $this->send('More cats', $this->visitedSite->formToken())->status,
        );
        $this->assertSame(["{$id}: More cats"], $this->visitedSite->fakeSuggestions->made);
    }

    public function test_the_page_holds_the_token_that_a_users_form_is_to_send(): void
    {
        $this->assertGreaterThan(0, $this->visitedSite->logIn());

        $this->assertStringContainsString(
            'name="form_token" value="' . $this->visitedSite->formToken() . '"',
            $this->visitedSite->answer(Requests::get(target: '/suggest', headers: []))->body,
        );
    }

    public function test_a_form_that_another_site_sent_in_a_users_name_is_refused(): void
    {
        $this->assertGreaterThan(0, $this->visitedSite->logIn());

        $this->assertSame(
            '/suggest',
            Headers::first(
                webResponse: $this->send('More cats', 'forged'),
                name: 'location',
            ),
        );
        $this->assertSame([], $this->visitedSite->fakeSuggestions->made);
    }

    public function test_an_empty_suggestion_is_refused(): void
    {
        $this->assertSame(
            422,
            $this->send(suggestion: '', formToken: '')->status,
        );
        $this->assertSame([], $this->visitedSite->fakeSuggestions->made);
    }

    public function test_a_suggestion_that_is_too_long_is_refused_and_kept_in_the_form(): void
    {
        $suggestion = str_repeat(string: 'a', times: 10_001);
        $webResponse = $this->send(suggestion: $suggestion, formToken: '');

        $this->assertSame(422, $webResponse->status);
        $this->assertStringContainsString('longer than 10000 characters', $webResponse->body);
        $this->assertStringContainsString($suggestion, $webResponse->body);
        $this->assertSame([], $this->visitedSite->fakeSuggestions->made);
    }

    public function test_a_suggestion_of_zero_is_a_suggestion(): void
    {
        $this->assertSame(
            303,
            $this->send(suggestion: '0', formToken: '')->status,
        );
        $this->assertSame(['nobody: 0'], $this->visitedSite->fakeSuggestions->made);
    }

    private function send(string $suggestion, string $formToken): WebResponse
    {
        return $this->visitedSite->answer(Requests::form(
            httpMethod: HttpMethod::Post,
            target: '/suggest',
            fields: ['suggest' => $suggestion, 'form_token' => $formToken],
        ));
    }
}
