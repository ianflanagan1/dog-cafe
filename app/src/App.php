<?php

declare(strict_types=1);

namespace App;

use App\Framework\Session\VisitorSession;
use App\Framework\Session\VisitorSessions;
use App\Http\ErrorResponses;
use App\Http\Website;
use Closure;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebRequestError;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Throwable;

final readonly class App
{
    /**
     * @param Closure(VisitorSession): Website $website Builds the site for one visitor, which fails when the database
     *                                                  can't be reached
     * @param Closure(VisitorSession): ErrorResponses $errorResponses
     */
    public function __construct(
        private VisitorSessions $visitorSessions,
        private Closure $website,
        private Closure $errorResponses,
        private Log $log,
    ) {
    }

    /**
     * The response to the one request that this process answers.
     *
     * @param Success<WebRequest>|Failure<WebRequestError> $result
     */
    public function respond(Success|Failure $result): WebResponse
    {
        if ($result instanceof Failure) {
            return WebResponse::empty(self::refusal($result->error));
        }

        $visitorSession = $this->visitorSessions->of($result->value);
        $webResponse = $this->answer($result->value, $visitorSession);
        $cookie = $visitorSession->cookie;

        return $cookie instanceof Cookie ? $webResponse->withCookie($cookie) : $webResponse;
    }

    private static function refusal(WebRequestError $webRequestError): ResponseStatus
    {
        return match ($webRequestError) {
            WebRequestError::UnknownMethod                                 => ResponseStatus::NotImplemented,
            WebRequestError::InvalidHeader, WebRequestError::BodyCutShort => ResponseStatus::BadRequest,
            WebRequestError::UnknownBodyLength                             => ResponseStatus::LengthRequired,
        };
    }

    /**
     * Whatever is thrown while the site is built or answers is logged, and the visitor told only that something went
     * wrong.
     */
    private function answer(WebRequest $webRequest, VisitorSession $visitorSession): WebResponse
    {
        try {
            return ($this->website)($visitorSession)->answer($webRequest);
        } catch (Throwable $throwable) {
            $this->log->record(LogEvent::fromThrowable("Can't answer a request", $throwable));

            return ($this->errorResponses)($visitorSession)->systemError($webRequest);
        }
    }
}
