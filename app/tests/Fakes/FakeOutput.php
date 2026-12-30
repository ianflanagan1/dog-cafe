<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Framework\Console\Output;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;

/**
 * Keeps what a command writes for the test to read.
 */
final class FakeOutput implements Output
{
    /** @var list<string> */
    public private(set) array $lines = [];

    /** @var list<string> */
    public private(set) array $errors = [];

    /**
     * The lines, one under another.
     */
    public function text(): string
    {
        return ImmutableList::join(ImmutableList::fromArray($this->lines), "\n");
    }

    /**
     * The errors, one under another.
     */
    public function errorText(): string
    {
        return ImmutableList::join(ImmutableList::fromArray($this->errors), "\n");
    }

    #[Override]
    public function line(string $text): void
    {
        $this->lines[] = $text;
    }

    #[Override]
    public function error(string $text): void
    {
        $this->errors[] = $text;
    }
}
