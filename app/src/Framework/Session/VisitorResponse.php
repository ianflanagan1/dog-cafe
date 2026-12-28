<?php

declare(strict_types=1);

namespace App\Framework\Session;

/**
 * What a page only for users answers a visitor who isn't logged in.
 */
enum VisitorResponse
{
    case LoginPage;
    case Unauthorized;
}
