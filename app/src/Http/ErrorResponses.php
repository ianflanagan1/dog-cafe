<?php

declare(strict_types=1);

namespace App\Http;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Support\BuiltUrl;
use App\Framework\View\ViewRenderer;
use App\Input\InputErrors;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpMessages\HttpMethod;
use IanFlanagan\PhpHttpServer\RedirectStatus;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * The responses to requests that can't be met: JSON for a client that asks for it, and otherwise a page.
 */
final readonly class ErrorResponses
{
    public function __construct(private ViewRenderer $viewRenderer)
    {
    }

    public function notFound(WebRequest $webRequest): WebResponse
    {
        return $this->error(
            webRequest: $webRequest,
            responseStatus: ResponseStatus::NotFound,
            errorCode: ErrorCode::ItemNotFound,
        );
    }

    public function notLoggedIn(WebRequest $webRequest): WebResponse
    {
        return $this->error(
            webRequest: $webRequest,
            responseStatus: ResponseStatus::Unauthorized,
            errorCode: ErrorCode::NotLoggedIn,
        );
    }

    /**
     * Sends a visitor to the login page, which returns them to the page they asked for.
     */
    public function logInFirst(WebRequest $webRequest): WebResponse
    {
        if (self::wantsJson($webRequest)) {
            return $this->notLoggedIn($webRequest);
        }

        return WebResponse::redirect(
            status: RedirectStatus::Found,
            // Only a page can be returned to, not a form's submission
            url: $webRequest->method === HttpMethod::Get
                ? BuiltUrl::of('/login?location=' . urlencode($webRequest->target))
                : SafeUrl::fromLiteral('/login'),
        );
    }

    /**
     * Refuses a form that didn't come from one of the visitor's own pages, or a login they didn't begin.
     */
    public function forbidden(): WebResponse
    {
        return $this->viewRenderer->error(ResponseStatus::Forbidden);
    }

    public function invalidInput(WebRequest $webRequest, InputErrors $inputErrors): WebResponse
    {
        return self::wantsJson($webRequest)
            ? ApiResponse::errors(ResponseStatus::UnprocessableContent, $inputErrors->errors)
            : $this->viewRenderer->error(ResponseStatus::UnprocessableContent);
    }

    public function systemError(WebRequest $webRequest): WebResponse
    {
        return $this->error(
            webRequest: $webRequest,
            responseStatus: ResponseStatus::InternalServerError,
            errorCode: ErrorCode::SystemError,
        );
    }

    private static function wantsJson(WebRequest $webRequest): bool
    {
        return str_contains($webRequest->header('accept') ?? '', 'application/json');
    }

    private function error(WebRequest $webRequest, ResponseStatus $responseStatus, ErrorCode $errorCode): WebResponse
    {
        return self::wantsJson($webRequest)
            ? ApiResponse::errors(
                responseStatus: $responseStatus,
                errors: ImmutableList::fromArray([Error::of(code: $errorCode, placeholders: [])]),
            )
            : $this->viewRenderer->error($responseStatus);
    }
}
