<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * @phpstan-type VenueTypeCacheArray list<array{
 *      value: int,
 *      name: non-empty-string,
 *      css_class: non-empty-string,
 * }>
 */
enum VenueType: int
{
    case Cafe       = 1;
    case Restaurant = 2;
    case Bar        = 3;

    /**
     * The types that a comma-separated list names, whatever its case. A name of no type is left out.
     *
     * @return list<self>
     */
    public static function fromCommaSeparatedString(string $names): array
    {
        $types = [];

        foreach (explode(',', strtolower($names)) as $name) {
            foreach (self::cases() as $case) {
                if (strtolower($case->name) === $name) {
                    $types[] = $case;
                }
            }
        }

        return $types;
    }

    /**
     * The types as the views and the JSON responses need them.
     *
     * Using an array instead of an Object allows caching with `json_decode()` which is more efficient than
     * `unserialize()`
     *
     * @param list<self> $types
     * @return VenueTypeCacheArray
     */
    public static function getCacheArray(array $types): array
    {
        return array_map(
            callback: static fn (self $type): array => [
                'value' => $type->value,
                'name' => $type->name,
                'css_class' => $type->cssClass(),
            ],
            array: $types,
        );
    }

    /**
     * Generate a string of value from an array of `VenueTypes`
     *
     * An empty array results in a string of all `VenueTypes` since this is usually the desired search behaviour.
     *
     * @param list<VenueType> $types
     * @return non-empty-string
     */
    public static function typesToString(array $types): string
    {
        if ($types === []) {
            return '123';
        }

        $output = '';

        foreach ($types as $type) {
            $output .= $type->value;
        }

        return $output;
    }

    /**
     * Return the CSS class associated with this value
     *
     * @return non-empty-string
     */
    public function cssClass(): string
    {
        return match ($this) {
            self::Cafe          => 'cafe',
            self::Restaurant    => 'restaurant',
            self::Bar           => 'bar',
        };
    }

    /**
     * Return the database column associated with this value
     *
     * @return 'is_cafe'|'is_restaurant'|'is_bar'
     */
    public function dbColumn(): string
    {
        return match ($this) {
            self::Cafe          => 'is_cafe',
            self::Restaurant    => 'is_restaurant',
            self::Bar           => 'is_bar',
        };
    }
}
