<?php

declare(strict_types=1);

namespace App\Framework\Routing;

use App\Framework\Errors\ErrorCode;
use App\Framework\Errors\NotFoundException;
use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Session\UnauthenticatedException;
use App\Framework\Session\VisitorResponse;
use App\Framework\Support\BuiltUrl;
use App\Framework\Support\StandardTypes;
use App\Framework\Validation\InputValidationException;
use App\Framework\View\ViewRenderer;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use Throwable;

/**
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class RouteExceptionHandler
{
    public function __construct(
        private ViewRenderer $viewRenderer,
        private Log $log,
    ) {
    }

    public function handle(Throwable $throwable, Request $request): Response
    {
        return match (true) {
            $throwable instanceof RouteNotFoundException,
            $throwable instanceof NotFoundException => $this->error(
                request: $request,
                status: 404,
                errorCode: ErrorCode::ItemNotFound,
            ),
            $throwable instanceof UnauthenticatedException => $this->visitorResponse(
                visitorResponse: $throwable->visitorResponse,
                request: $request,
            ),
            $throwable instanceof InputValidationException => $this->invalidInput($throwable, $request),
            default => $this->systemError($throwable, $request),
        };
    }

    private function visitorResponse(VisitorResponse $visitorResponse, Request $request): Response
    {
        if ($visitorResponse === VisitorResponse::LoginPage && !$request->wantsJson()) {
            return Response::redirect(
                status: 302,
                // Only a page can be returned to, not a form's submission
                url: $request->method === HttpMethod::GET
                    ? BuiltUrl::of('/login?location=' . urlencode($request->target))
                    : SafeUrl::fromLiteral('/login'),
            );
        }

        return $this->error(
            request: $request,
            status: 401,
            errorCode: ErrorCode::NotLoggedIn,
        );
    }

    private function invalidInput(InputValidationException $inputValidationException, Request $request): Response
    {
        return $request->wantsJson()
            ? Response::jsonErrors(status: 422, errors: $inputValidationException->errors)
            : $this->viewRenderer->error(422);
    }

    private function systemError(Throwable $throwable, Request $request): Response
    {
        $this->log->record(LogEvent::fromThrowable("Can't answer a request", $throwable));

        return $this->error(
            request: $request,
            status: 500,
            errorCode: ErrorCode::SystemError,
        );
    }

    /**
     * @param PosInt $status
     */
    private function error(Request $request, int $status, ErrorCode $errorCode): Response
    {
        return $request->wantsJson()
            ? Response::jsonError($status, $errorCode)
            : $this->viewRenderer->error($status);
    }
}
