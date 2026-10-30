<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class AutowiringB
{
    public function __construct(
        public readonly AutowiringC1 $c1,
        public readonly AutowiringC2 $c2,
        public readonly AutowiringD $d,
        public readonly int $int = 2,
        public readonly string $string = 'b',
    ) {
    }
}
