<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Suggestions\Suggestions;
use Override;

/**
 * Suggestions held in memory, each as "user: text"
 */
final class FakeSuggestions implements Suggestions
{
    /** @var list<string> */
    public private(set) array $made = [];

    #[Override]
    public function add(string $text, ?int $appUserId): void
    {
        $this->made[] = ($appUserId ?? 'nobody') . ': ' . $text;
    }
}
