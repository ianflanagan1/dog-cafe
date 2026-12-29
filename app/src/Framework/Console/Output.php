<?php

declare(strict_types=1);

namespace App\Framework\Console;

/**
 * Where a command writes: results apart from errors, so a caller can pipe one without the other
 */
interface Output
{
    public function line(string $text): void;

    public function error(string $text): void;
}
