<?php

declare(strict_types=1);

namespace Tests\Fixtures\Routing;

use App\Framework\Routing\Attributes\Get;

final class LongRouteController
{
    #[Get('/abc/def/ghi/jkl/mno/pqr/stu/vwx/:para1')]
    public function get(string $para1): void
    {
    }
}
