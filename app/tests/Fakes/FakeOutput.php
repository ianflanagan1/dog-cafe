<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Framework\Console\Output;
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
