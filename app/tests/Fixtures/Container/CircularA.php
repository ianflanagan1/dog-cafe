<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class CircularA
{
    public function __construct(public CircularB $b)
    {
    }
}
