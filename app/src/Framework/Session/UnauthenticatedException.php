<?php

declare(strict_types=1);

namespace App\Framework\Session;

use RuntimeException;

final class UnauthenticatedException extends RuntimeException
{
    public function __construct(public readonly VisitorResponse $visitorResponse)
    {
        parent::__construct();
    }
}
