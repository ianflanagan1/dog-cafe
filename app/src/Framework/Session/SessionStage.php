<?php

declare(strict_types=1);

namespace App\Framework\Session;

enum SessionStage
{
    /** Neither read, written nor closed yet */
    case Unused;

    /** Read or written, and holding its lock */
    case Open;

    /** Closed before anything was read, so its values aren't loaded */
    case ClosedUnread;

    /** Closed with its values loaded, so they can still be read */
    case Closed;
}
