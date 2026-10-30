<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class AutowiringD
{
    public function __construct(
        public int $int = 4,
        public string $string = 'd',
    ) {
    }
}
