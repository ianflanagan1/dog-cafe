<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class CircularB
{
    public function __construct(public CircularC $c)
    {
    }
}
