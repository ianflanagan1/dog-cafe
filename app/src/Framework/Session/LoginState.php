<?php

declare(strict_types=1);

namespace App\Framework\Session;

enum LoginState
{
    case LoggedIn;
    case LoggedOut;
}
