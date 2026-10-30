<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class AutowiringA
{
    public function __construct(
        public AutowiringB $b,
        public AutowiringD $d,
        public int $int = 1,
        public string $string = 'a',
    ) {
    }
}
