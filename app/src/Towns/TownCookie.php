<?php

declare(strict_types=1);

namespace App\Towns;

use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpHttpServer\Cookie;
use IanFlanagan\PhpHttpServer\CookieSameSite;
use IanFlanagan\PhpHttpServer\CookieTransport;
use IanFlanagan\PhpHttpServer\CookieVisibility;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpResultType\Success;
use LogicException;

/**
 * The cookie in which a browser keeps the town last looked at, so that a visitor needs no session for it.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class TownCookie
{
    private const string NAME = 'town';

    private const int MAX_AGE_SECONDS = 31_536_000; // 1 year

    public function __construct(private CookieTransport $cookieTransport)
    {
    }

    /**
     * The ID of the town that the request's cookie holds. Null when it holds none.
     *
     * @return ?PosInt
     */
    public function townIdIn(WebRequest $webRequest): ?int
    {
        $text = $webRequest->cookies()->first(self::NAME) ?? '';

        if (!ctype_digit($text)) {
            return null;
        }

        $id = (int) $text;

        return $id > 0 ? $id : null;
    }

    public function holding(Town $town): Cookie
    {
        $result = Cookie::parse(
            name: self::NAME,
            value: (string) $town->id,
            maxAgeSeconds: self::MAX_AGE_SECONDS,
            domain: null,
            path: '/',
            transport: $this->cookieTransport,
            visibility: CookieVisibility::HiddenFromScripts,
            sameSite: CookieSameSite::Lax,
        );

        return $result instanceof Success
            ? $result->value
            : throw new LogicException("The town's cookie can't be made: {$result->error->name}");
    }
}
