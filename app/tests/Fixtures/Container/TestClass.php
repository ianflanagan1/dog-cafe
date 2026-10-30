<?php

declare(strict_types=1);

namespace Tests\Fixtures\Container;

use stdClass;

final class TestClass
{
    public static function createInstance(): stdClass
    {
        return new stdClass();
    }
}
