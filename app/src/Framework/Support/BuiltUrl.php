<?php

declare(strict_types=1);

namespace App\Framework\Support;

use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpResultType\Success;
use InvalidArgumentException;

/**
 * Addresses this program puts together from parts, such as a route and an id, which only a bug makes unsafe.
 */
final readonly class BuiltUrl
{
    private function __construct()
    {
    }

    /**
     * The http(s) address or absolute path on this site that the text is. Throws InvalidArgumentException when it is
     * neither, so parse an address from outside with SafeUrl instead.
     */
    public static function of(string $address): SafeUrl
    {
        $result = SafeUrl::parse($address);

        return $result instanceof Success
            ? $result->value
            : throw new InvalidArgumentException('Neither an http(s) address nor an absolute path: ' . $address);
    }
}
