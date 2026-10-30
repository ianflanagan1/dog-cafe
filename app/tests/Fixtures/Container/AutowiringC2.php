<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class AutowiringC2
{
    public function __construct(
        public readonly int $int = 3,
        public readonly string $string = 'c2',
    ) {
    }
}
