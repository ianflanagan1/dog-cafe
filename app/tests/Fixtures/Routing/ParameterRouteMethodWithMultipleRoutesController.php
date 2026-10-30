<?php

declare(strict_types=1);

namespace Tests\Fixtures\Routing;

use App\Framework\Routing\Attributes\Get;

final class ParameterRouteMethodWithMultipleRoutesController
{
    #[Get('/:para1')]
    #[Get('/abc/:para1')]
    #[Get('/:para1/def')]
    #[Get('/ghi/:para1/jkl')]
    public function get(string $para1): void
    {
    }
}
