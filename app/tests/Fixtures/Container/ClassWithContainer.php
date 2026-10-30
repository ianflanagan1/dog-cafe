<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

use App\Framework\Container\Container;

final class ClassWithContainer
{
    public function __construct(
        public readonly Container $containerFromInterface,
        public readonly Container $containerFromClass,
    ) {
    }
}
