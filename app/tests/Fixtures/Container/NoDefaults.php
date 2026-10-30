<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class NoDefaults
{
    public function __construct(public int $a)
    {
    }
}
