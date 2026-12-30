<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Reads which packages Composer installed.
 */
final readonly class VendorPackages
{
    private function __construct()
    {
    }

    /**
     * The packages in Composer's installed.json that aren't for development only and have files, ordered by name. None
     * when it isn't such a file.
     *
     * @return ImmutableList<VendorPackage>
     */
    public static function inProduction(string $installedJson): ImmutableList
    {
        $installed = json_decode(
            json: $installedJson,
            associative: null,
            flags: JSON_OBJECT_AS_ARRAY,
        );
        $packages = is_array($installed) ? $installed['packages'] ?? null : null;
        $namesForDevelopment = is_array($installed) ? $installed['dev-package-names'] ?? null : null;
        $developmentOnly = ImmutableList::fromArray(
            is_array($namesForDevelopment) && array_is_list($namesForDevelopment) ? $namesForDevelopment : [],
        );

        return ImmutableList::fromArray(is_array($packages) && array_is_list($packages) ? $packages : [])
            ->mapNotNull(
                static fn (mixed $package): ?VendorPackage => is_array($package) ? self::parse($package) : null,
            )
            ->filter(
                static fn (VendorPackage $vendorPackage): bool => !$developmentOnly->some(
                    static fn (mixed $name): bool => $name === $vendorPackage->name,
                ),
            )
            ->sortBy(static fn (VendorPackage $vendorPackage): string => $vendorPackage->name);
    }

    /**
     * Null for a package without files, such as one that only requires others.
     *
     * @param array<mixed> $package
     */
    private static function parse(array $package): ?VendorPackage
    {
        $name = $package['name'] ?? null;
        $dist = $package['dist'] ?? null;
        // Composer links such a package to its clone on this machine, which also has its development tools, their
        // caches and its tests
        $isClone = is_array($dist) && ($dist['type'] ?? null) === 'path';

        return is_string($name) && isset($package['install-path'])
            ? VendorPackage::of(
                name: $name,
                unshipped: ImmutableList::fromArray($isClone ? ['cache', 'tests', 'vendor'] : []),
            )
            : null;
    }
}
