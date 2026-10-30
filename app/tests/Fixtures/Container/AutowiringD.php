<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class AutowiringD
{
    public function __construct(
        public readonly int $int = 4,
        public readonly string $string = 'd',
    ) {
    }
}
