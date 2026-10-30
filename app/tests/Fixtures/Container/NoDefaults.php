<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class NoDefaults
{
    public function __construct(public readonly int $a)
    {
    }
}
