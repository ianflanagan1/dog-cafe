<?php

declare(strict_types=1);

namespace App\Suggestions;

use App\Framework\Support\StandardTypes;

/**
 * What people have suggested for the site.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
interface Suggestions
{
    /**
     * @param ?PosInt $appUserId Who made it, or null for someone who isn't logged in
     */
    public function add(string $text, ?int $appUserId): void;
}
