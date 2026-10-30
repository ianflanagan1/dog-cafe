<?php

declare(strict_types=1);

namespace App\Framework\Session;

interface SessionInterface
{
    public function close(): void;

    /**
     * The value stored under the key, or null when there is none
     */
    public function get(string $key): mixed;

    /**
     * Gives the session a new id, keeping its data, so an id an attacker fixed before login is useless after it
     */
    public function regenerate(): void;

    /**
     * Deletes the session's data and expires its cookie. Like close(), no further writes are accepted
     */
    public function destroy(): void;

    public function put(string $key, mixed $value): void;
}
