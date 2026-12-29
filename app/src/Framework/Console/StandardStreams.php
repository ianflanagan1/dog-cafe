<?php

declare(strict_types=1);

namespace App\Framework\Console;

use IanFlanagan\PhpConsole\Console as StandardConsole;
use Override;

/**
 * Writes results to standard output and errors to standard error, each as a line
 */
final readonly class StandardStreams implements Output
{
    public function __construct(private StandardConsole $standardConsole)
    {
    }

    #[Override]
    public function line(string $text): void
    {
        $this->standardConsole->writeOutput($text . "\n");
    }

    #[Override]
    public function error(string $text): void
    {
        $this->standardConsole->writeError($text . "\n");
    }
}
