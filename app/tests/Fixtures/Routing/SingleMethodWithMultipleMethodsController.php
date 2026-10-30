<?php

declare(strict_types=1);

namespace Tests\Fixtures\Routing;

use App\Framework\Routing\Attributes\Delete;
use App\Framework\Routing\Attributes\Get;
use App\Framework\Routing\Attributes\Post;

final class SingleMethodWithMultipleMethodsController
{
    #[Get('/abc')]
    public function get(): void
    {
    }

    #[Post('/abc')]
    public function post(): void
    {
    }

    #[Delete('/abc')]
    public function delete(): void
    {
    }
}
