<?php

declare(strict_types=1);

namespace App;

use App\Framework\Container\Container;
use App\Framework\Session\VisitorSession;
use App\Http\ErrorResponses;
use App\Http\Website;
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
    public function __construct(private Container $container)
    {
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

        $this->container->set(WebRequest::class, $result->value);
        $webResponse = $this->answer($result->value);

        /** @var VisitorSession */
        $visitorSession = $this->container->get(VisitorSession::class);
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
    private function answer(WebRequest $webRequest): WebResponse
    {
        try {
            /** @var Website */
            $website = $this->container->get(Website::class);

            return $website->answer($webRequest);
        } catch (Throwable $throwable) {
            /** @var Log */
            $log = $this->container->get(Log::class);
            $log->record(LogEvent::fromThrowable("Can't answer a request", $throwable));

            /** @var ErrorResponses */
            $errorResponses = $this->container->get(ErrorResponses::class);

            return $errorResponses->systemError($webRequest);
        }
    }
}
