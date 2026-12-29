<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

final readonly class AutowiringC1
{
    public function __construct(
        public AutowiringD $d,
    ) {
    }
}
