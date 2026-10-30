<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

use App\Framework\Container\Container;

final readonly class ClassWithContainer
{
    public function __construct(
        public Container $containerFromInterface,
        public Container $containerFromClass,
    ) {
    }
}
