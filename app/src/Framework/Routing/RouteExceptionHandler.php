<?php

declare(strict_types=1);

namespace App\Framework\Routing;

use App\Framework\Errors\ErrorCode;
use App\Framework\Errors\NotFoundException;
use App\Framework\Errors\SystemException;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Session\UnauthenticatedException;
use App\Framework\Session\VisitorResponse;
use App\Framework\Support\Log;
use App\Framework\Validation\InputValidationException;
use App\Framework\View\ViewRenderer;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Throwable;

final readonly class RouteExceptionHandler
{
    public function __construct(private ViewRenderer $viewRenderer)
    {
    }

    public function handle(Throwable $throwable, Request $request): Response
    {
        if ($throwable instanceof RouteNotFoundException || $throwable instanceof NotFoundException) {
            return $request->wantsJson()
                ? Response::jsonError(status: 404, errorCode: ErrorCode::ItemNotFound)
                : $this->viewRenderer->error(status: 404);
        }

        if ($throwable instanceof UnauthenticatedException) {
            if ($request->wantsJson()) {
                return Response::jsonError(status: 401, errorCode: ErrorCode::NotLoggedIn);
            }

            return match ($throwable->visitorResponse) {
                VisitorResponse::LoginPage => Response::redirect(status: 302, url: SafeUrl::fromLiteral('/login')),
                VisitorResponse::Unauthorized => $this->viewRenderer->error(status: 401),
            };
        }

        if ($throwable instanceof InputValidationException) {
            return $request->wantsJson()
                ? Response::jsonErrors(status: 422, errors: $throwable->errors)
                : $this->viewRenderer->error(status: 422);
        }

        if ($throwable instanceof SystemException) {
            Log::exception($throwable);

            return $request->wantsJson()
                ? Response::jsonError(status: 500, errorCode: ErrorCode::SystemError)
                : $this->viewRenderer->error(status: 500);
        }

        // Fallback: unhandled exception
        Log::exception($throwable);

        return $request->wantsJson()
            ? Response::jsonError(status: 500, errorCode: ErrorCode::SystemError)
            : $this->viewRenderer->error(status: 500);
    }
}
