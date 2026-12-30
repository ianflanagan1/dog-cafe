<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Session\Auth;
use App\Framework\Session\FormTokens;
use App\Framework\View\ViewRenderer;
use App\Input\FormFields;
use App\Input\InputText;
use App\Suggestions\Suggestions;
use App\Views\SuggestPage;
use App\Views\SuggestSuccessPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpServer\RedirectStatus;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;

final readonly class SuggestController
{
    private const string SENT = 'sent';

    private const string SUGGESTION = 'suggest';

    private const int LONGEST_SUGGESTION = 10_000;

    public function __construct(
        private ViewRenderer $viewRenderer,
        private FormTokens $formTokens,
        private Suggestions $suggestions,
        private Auth $auth,
    ) {
    }

    /**
     * Render a fresh Add Suggestion page, or thanks for the suggestion just sent.
     */
    public function suggestGet(WebRequest $webRequest): WebResponse
    {
        return $this->viewRenderer->render(
            responseStatus: ResponseStatus::Ok,
            page: $webRequest->query()->first(self::SENT) !== null
                ? new SuggestSuccessPage()
                : new SuggestPage(
                    formToken: $this->formTokens->forPage(),
                    suggestion: '',
                    errors: ImmutableList::empty(),
                ),
        );
    }

    /**
     * Handle a posted suggestion. On failure, render the Add Suggestion page with errors and prefilled input.
     * On success, redirect to the thanks.
     */
    public function suggestPost(WebRequest $webRequest): WebResponse
    {
        $requestFields = FormFields::in($webRequest);

        if (!$this->formTokens->accept($requestFields->first('form_token'))) {
            return WebResponse::redirect(RedirectStatus::SeeOther, SafeUrl::fromLiteral(SuggestPage::PATH));
        }

        $result = InputText::required(
            requestFields: $requestFields,
            name: self::SUGGESTION,
            longest: self::LONGEST_SUGGESTION,
        );

        if ($result instanceof Failure) {
            return $this->viewRenderer->render(
                responseStatus: ResponseStatus::UnprocessableContent,
                page: new SuggestPage(
                    formToken: $this->formTokens->forPage(),
                    suggestion: $requestFields->first(self::SUGGESTION) ?? '',
                    errors: ImmutableList::fromArray([$result->error]),
                ),
            );
        }

        $this->suggestions->add($result->value, $this->auth->id());

        // A redirect, so that reloading the page doesn't send the suggestion again
        return WebResponse::redirect(
            status: RedirectStatus::SeeOther,
            url: SafeUrl::fromLiteral(SuggestPage::PATH . '?' . self::SENT . '=1'),
        );
    }
}
