<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Reads which of PHP's functions a php.ini disables.
 */
final readonly class DisabledFunctionNames
{
    private function __construct()
    {
    }

    /**
     * The names in a php.ini's disable_functions, in lower case. None when it has no such line.
     *
     * @return ImmutableList<string>
     */
    public static function in(string $ini): ImmutableList
    {
        $settings = parse_ini_string(
            ini_string: $ini,
            process_sections: false,
            scanner_mode: INI_SCANNER_RAW,
        );
        $names = is_array($settings) ? $settings['disable_functions'] ?? '' : '';

        return ImmutableList::fromArray(explode(',', is_string($names) ? strtolower($names) : ''))
            ->map(static fn (string $name): string => trim($name))
            ->filter(static fn (string $name): bool => $name !== '');
    }
}
