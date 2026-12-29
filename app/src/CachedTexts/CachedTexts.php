<?php

declare(strict_types=1);

namespace App\CachedTexts;

/**
 * Texts kept to save working them out again. Any of them may be gone by the next request.
 */
interface CachedTexts
{
    /**
     * The text kept under the key. Null when there is none.
     *
     * @param non-empty-string $key
     */
    public function find(string $key): ?string;

    /**
     * Keeps the text in place of any under the key, for that long at most.
     *
     * @param non-empty-string $key
     * @param int<1, max> $seconds
     */
    public function keep(string $key, string $text, int $seconds): void;
}
