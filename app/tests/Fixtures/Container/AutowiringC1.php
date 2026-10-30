<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class AutowiringC1
{
    public function __construct(
        public readonly AutowiringD $d,
        public readonly int $int = 3,
        public readonly string $string = 'c1',
    ) {
    }
}
