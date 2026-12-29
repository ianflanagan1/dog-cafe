<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Media\MediaUrl;
use App\Framework\Session\Auth;
use App\Framework\Session\FormTokens;
use App\Framework\Session\VisitorSession;
use App\Framework\View\ViewRenderer;
use App\Http\Controllers\SuggestController;
use App\Http\FormRequests\SuggestRequest;
use App\Views\DogCafeSite;
use IanFlanagan\PhpFiles\LocalFiles;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;
use Tests\Fakes\FakeSuggestions;

final class SuggestControllerTest extends TestCase
{
    private Browser $browser;

    private FakeSuggestions $fakeSuggestions;

    #[Override]
    protected function setUp(): void
    {
        $this->browser = Browser::withoutCookies();
        $this->fakeSuggestions = new FakeSuggestions();
    }

    public function test_a_visitor_can_suggest_something_and_is_thanked_on_a_page_that_can_be_reloaded(): void
    {
        $response = $this->send(suggestion: 'More cats', formToken: '');

        $this->assertSame(['nobody: More cats'], $this->fakeSuggestions->made);
        $this->assertSame(303, $response->status);
        $this->assertSame(['location' => '/suggest?sent=1'], $response->headers);
        $this->assertStringContainsString('Thank you!', $this->open(['sent' => '1'])->body);
    }

    public function test_a_users_suggestion_is_theirs(): void
    {
        $this->logIn();

        $this->assertSame(
            303,
            $this->send('More cats', new FormTokens($this->browser->request())->forPage())->status,
        );
        $this->assertSame(['7: More cats'], $this->fakeSuggestions->made);
    }

    public function test_the_page_holds_the_token_that_a_users_form_is_to_send(): void
    {
        $this->logIn();

        $this->assertStringContainsString(
            'name="form_token" value="' . new FormTokens($this->browser->request())->forPage() . '"',
            $this->open([])->body,
        );
    }

    public function test_a_form_that_another_site_sent_in_a_users_name_is_refused(): void
    {
        $this->logIn();

        $this->assertSame(
            ['location' => '/suggest'],
            $this->send('More cats', 'forged')->headers,
        );
        $this->assertSame([], $this->fakeSuggestions->made);
    }

    public function test_an_empty_suggestion_is_refused(): void
    {
        $this->assertSame(
            422,
            $this->send(suggestion: '', formToken: '')->status,
        );
        $this->assertSame([], $this->fakeSuggestions->made);
    }

    private static function viewRenderer(VisitorSession $visitorSession): ViewRenderer
    {
        return new ViewRenderer(
            auth: new Auth($visitorSession),
            mediaUrl: new MediaUrl('/media'),
            site: new DogCafeSite(),
            localFiles: new LocalFiles(),
            assetManifestPath: __DIR__ . '/../../../Fixtures/View/manifest.json',
        );
    }

    private function logIn(): void
    {
        $visitorSession = $this->browser->request();
        new Auth($visitorSession)->login(id: 7, picture: null);
        $this->browser->receive($visitorSession);
    }

    /**
     * @param array<string, string> $query
     */
    private function open(array $query): Response
    {
        $visitorSession = $this->browser->request();

        return new SuggestController()->suggestGet(
            request: new Request(
                method: HttpMethod::GET,
                target: '/suggest',
                query: $query,
                parsedBody: [],
                headers: [],
                serverParams: [],
            ),
            viewRenderer: self::viewRenderer($visitorSession),
            formTokens: new FormTokens($visitorSession),
        );
    }

    private function send(string $suggestion, string $formToken): Response
    {
        $visitorSession = $this->browser->request();

        return new SuggestController()->suggestPost(
            suggestRequest: new SuggestRequest(new Request(
                method: HttpMethod::POST,
                target: '/suggest',
                query: [],
                parsedBody: ['suggest' => $suggestion, 'form_token' => $formToken],
                headers: [],
                serverParams: [],
            )),
            viewRenderer: self::viewRenderer($visitorSession),
            formTokens: new FormTokens($visitorSession),
            suggestions: $this->fakeSuggestions,
            auth: new Auth($visitorSession),
        );
    }
}
