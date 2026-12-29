<?php

declare(strict_types=1);

namespace App\Framework\Session;

use App\Framework\Support\StandardTypes;

/**
 * Helper for managing named lists stored in the session.
 *
 * Provides operations to retrieve, add to, check for, and consume values from
 * session-backed lists while enforcing size limits and normalizing missing data
 * to empty arrays. Intended for lightweight per-user history or recent-item lists.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class SessionListManager
{
    public function __construct(
        private SessionInterface $session,
    ) {
    }

    /**
     * @param non-empty-string $key
     * @return list<mixed>
     */
    public function getAllValues(string $key): array
    {
        $res = $this->session->get($key);

        return is_array($res) && array_is_list($res)
            ? $res
            : [];
    }

    /**
     * @param non-empty-string $key
     * @param PosInt $max
     */
    public function addValue(string $key, mixed $value, int $max): void
    {
        $list = $this->getAllValues($key);
        $list[] = $value;

        // If exceeds $max, trim oldest values
        if (count($list) > $max) {
            $list = array_slice(
                array: $list,
                offset: -$max,
                preserve_keys: false,
            );
        }

        $this->session->put($key, $list);
    }

    /**
     * @param non-empty-string $key
     */
    public function consumeValue(string $key, mixed $value): bool
    {
        $list = $this->getAllValues($key);
        $index = array_search(
            needle: $value,
            haystack: $list,
            strict: true,
        );

        if ($index === false) {
            return false;
        }

        array_splice(
            array: $list,
            offset: $index,
            length: 1,
        );
        $this->session->put($key, $list);

        return true;
    }
}
