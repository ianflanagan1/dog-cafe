<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final class AutowiringA
{
    public function __construct(
        public readonly AutowiringB $b,
        public readonly AutowiringD $d,
        public readonly int $int = 1,
        public readonly string $string = 'a',
    ) {
    }
}
