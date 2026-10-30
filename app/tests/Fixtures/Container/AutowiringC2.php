<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class AutowiringC2
{
    public function __construct(
        public int $int = 3,
        public string $string = 'c2',
    ) {
    }
}
