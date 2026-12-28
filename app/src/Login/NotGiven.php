<?php

declare(strict_types=1);

namespace App\Login;

/**
 * Stands where an account has something that its provider left out.
 */
enum NotGiven
{
    case ByProvider;
}
