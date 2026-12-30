<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\CachedTexts\CachedTexts;
use Override;

/**
 * Texts held in memory, which never expire.
 */
final class FakeCachedTexts implements CachedTexts
{
    /**
     * @param array<int|string, string> $texts Each under its key
     */
    public function __construct(public private(set) array $texts)
    {
    }

    #[Override]
    public function find(string $key): ?string
    {
        return $this->texts[$key] ?? null;
    }

    #[Override]
    public function keep(string $key, string $text, int $seconds): void
    {
        $this->texts[$key] = $text;
    }

    /**
     * Puts the text in place of every one that is kept.
     */
    public function replaceAll(string $text): void
    {
        foreach (array_keys($this->texts) as $key) {
            $this->texts[$key] = $text;
        }
    }
}
