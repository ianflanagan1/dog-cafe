<?php

declare(strict_types=1);

namespace Tests\Fixtures\Routing;

use App\Framework\Routing\Attributes\Get;

final class SegmentRouteMethodWithMultipleRoutesController
{
    #[Get('/')]
    #[Get('/abc')]
    #[Get('/abc/def')]
    #[Get('/123/456/789')]
    public function get(): void
    {
    }
}
