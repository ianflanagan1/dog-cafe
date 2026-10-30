<?php

declare(strict_types=1);

namespace App\Framework\Session;

/**
 * Cookies sent to the browser with the response
 */
interface CookieSenderInterface
{
    /**
     * @param array{expires: int, path: string, domain: string, secure: bool, httponly: bool, samesite: 'Lax'|'lax'|'Strict'|'strict'|'None'|'none'} $options
     */
    public function send(string $name, string $value, array $options): void;
}
