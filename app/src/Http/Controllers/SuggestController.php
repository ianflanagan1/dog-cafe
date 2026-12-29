<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Errors\Error;
use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Framework\Routing\Attributes\Post;
use App\Framework\Session\Auth;
use App\Framework\Session\FormTokenHandler;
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

    #[Get(path: self::SUGGEST_ROUTE)]
    /**
     * Render a fresh Add Suggestion page.
     */
    public function suggestGet(ViewRenderer $viewRenderer, FormTokenHandler $formTokenHandler): Response
    {
        return $this->renderSuggestPage(
            viewRenderer: $viewRenderer,
            formTokenHandler: $formTokenHandler,
            status: 200,
            inputs: [],
            errors: [],
        );
    }

    #[Post(path: self::SUGGEST_ROUTE)]
    /**
     * Handle a posted suggestion. On failure, render the Add Suggestion page with errors and prefilled input.
     * On success, redirect to the success page.
     */
    public function suggestPost(
        SuggestRequest $suggestRequest,
        ViewRenderer $viewRenderer,
        FormTokenHandler $formTokenHandler,
        Suggestions $suggestions,
        Auth $auth,
    ): Response {
        if (!$formTokenHandler->isValidToken(self::SUGGEST_ROUTE, $suggestRequest->formToken('form_token'))) {
            return Response::redirect(status: 303, url: SafeUrl::fromLiteral(self::SUGGEST_ROUTE));
        }

        try {
            /** @var SuggestValidated */
            $validated = $suggestRequest->validate();

        } catch (InputValidationException $inputValidationException) {
            return $this->renderSuggestPage(
                viewRenderer: $viewRenderer,
                formTokenHandler: $formTokenHandler,
                status: 422,
                inputs: $inputValidationException->inputs,
                errors: $inputValidationException->errors,
            );
        }

        $suggestions->add($validated['suggest'], $auth->id());

        return $viewRenderer->render(status: 201, page: new SuggestSuccessPage());
    }

    /**
     * @param PosInt $status
     * @param Inputs $inputs
     * @param list<Error> $errors
     */
    private function renderSuggestPage(
        ViewRenderer $viewRenderer,
        FormTokenHandler $formTokenHandler,
        int $status,
        array $inputs,
        array $errors,
    ): Response {
        $suggestion = $inputs['suggest'] ?? '';

        return $viewRenderer->render(
            status: $status,
            page: new SuggestPage(
                formToken: $formTokenHandler->createToken(self::SUGGEST_ROUTE),
                suggestion: is_string($suggestion) ? $suggestion : '',
                errors: $errors,
            ),
        );
    }
}
