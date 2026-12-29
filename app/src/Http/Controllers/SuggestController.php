<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Errors\Error;
use App\Framework\Http\Controller;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\Routing\Attributes\Post;
use App\Framework\Session\Auth;
use App\Framework\Session\FormTokens;
use App\Framework\Support\StandardTypes;
use App\Framework\Validation\InputValidationException;
use App\Framework\View\ViewRenderer;
use App\Http\FormRequests\SuggestRequest;
use App\Suggestions\Suggestions;
use App\Views\SuggestPage;
use App\Views\SuggestSuccessPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;

/**
 * @phpstan-import-type Inputs from StandardTypes
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type SuggestValidated from SuggestRequest
 */
final readonly class SuggestController extends Controller
{
    private const string SUGGEST_ROUTE = SuggestPage::PATH;

    private const string SENT = 'sent';

    #[Get(path: self::SUGGEST_ROUTE)]
    /**
     * Render a fresh Add Suggestion page, or thanks for the suggestion just sent.
     */
    public function suggestGet(Request $request, ViewRenderer $viewRenderer, FormTokens $formTokens): Response
    {
        if (array_key_exists(self::SENT, $request->query)) {
            return $viewRenderer->render(status: 200, page: new SuggestSuccessPage());
        }

        return $this->renderSuggestPage(
            viewRenderer: $viewRenderer,
            formTokens: $formTokens,
            status: 200,
            inputs: [],
            errors: [],
        );
    }

    #[Post(path: self::SUGGEST_ROUTE)]
    /**
     * Handle a posted suggestion. On failure, render the Add Suggestion page with errors and prefilled input.
     * On success, redirect to the thanks.
     */
    public function suggestPost(
        SuggestRequest $suggestRequest,
        ViewRenderer $viewRenderer,
        FormTokens $formTokens,
        Suggestions $suggestions,
        Auth $auth,
    ): Response {
        if (!$formTokens->accept($suggestRequest->formToken('form_token'))) {
            return Response::redirect(status: 303, url: SafeUrl::fromLiteral(self::SUGGEST_ROUTE));
        }

        try {
            /** @var SuggestValidated */
            $validated = $suggestRequest->validate();

        } catch (InputValidationException $inputValidationException) {
            return $this->renderSuggestPage(
                viewRenderer: $viewRenderer,
                formTokens: $formTokens,
                status: 422,
                inputs: $inputValidationException->inputs,
                errors: $inputValidationException->errors,
            );
        }

        $suggestions->add($validated['suggest'], $auth->id());

        // A redirect, so that reloading the page doesn't send the suggestion again
        return Response::redirect(status: 303, url: SafeUrl::fromLiteral(self::SUGGEST_ROUTE . '?' . self::SENT . '=1'));
    }

    /**
     * @param PosInt $status
     * @param Inputs $inputs
     * @param list<Error> $errors
     */
    private function renderSuggestPage(
        ViewRenderer $viewRenderer,
        FormTokens $formTokens,
        int $status,
        array $inputs,
        array $errors,
    ): Response {
        $suggestion = $inputs['suggest'] ?? '';

        return $viewRenderer->render(
            status: $status,
            page: new SuggestPage(
                formToken: $formTokens->forPage(),
                suggestion: is_string($suggestion) ? $suggestion : '',
                errors: $errors,
            ),
        );
    }
}
