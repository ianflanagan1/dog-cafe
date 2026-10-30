<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class AutowiringB
{
    public function __construct(
        public AutowiringC1 $c1,
        public AutowiringC2 $c2,
        public AutowiringD $d,
        public int $int = 2,
        public string $string = 'b',
    ) {
    }
}
