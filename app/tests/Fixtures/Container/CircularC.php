<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class CircularC
{
    public function __construct(public CircularA $a)
    {
    }
}
