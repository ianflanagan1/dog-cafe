<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Views\SuggestPage;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class SuggestPageTest extends TestCase
{
    public function test_a_fresh_form_is_empty_and_shows_no_error(): void
    {
        $body = new SuggestPage(
            formToken: 'token',
            suggestion: '',
            errors: ImmutableList::empty(),
        )->body()->markup;

        $this->assertStringContainsString('<p class="error"></p>', $body);
        $this->assertStringContainsString('<textarea name="suggest" id="suggest"></textarea>', $body);
        $this->assertStringContainsString('name="form_token" value="token"/>', $body);
    }

    public function test_a_rejected_suggestion_is_kept_with_each_error(): void
    {
        $body = new SuggestPage(
            formToken: 'token',
            suggestion: '</textarea><script>',
            errors: ImmutableList::fromArray([
                Error::of(code: ErrorCode::ItemNotFound, placeholders: []),
                Error::of(
                    code: ErrorCode::ParameterTooLong,
                    placeholders: ['field' => 'suggest', 'parameter' => 9],
                ),
            ]),
        )->body()->markup;

        $this->assertStringContainsString(
            '<p class="error">Item not found. `suggest` can&#039;t be longer than 9. </p>',
            $body,
        );
        $this->assertStringContainsString('id="suggest">&lt;/textarea&gt;&lt;script&gt;</textarea>', $body);
    }

    public function test_the_page_is_titled(): void
    {
        $this->assertSame(
            "    <title>Suggest a feature</title>\n    <link rel=\"canonical\" href=\"/suggest\" />",
            new SuggestPage(
                formToken: 'token',
                suggestion: '',
                errors: ImmutableList::empty(),
            )->head()->markup,
        );
    }

    public function test_there_is_no_search(): void
    {
        $this->assertFalse(new SuggestPage(
            formToken: 'token',
            suggestion: '',
            errors: ImmutableList::empty(),
        )->hasSearch());
    }
}
