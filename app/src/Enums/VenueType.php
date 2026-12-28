<?php

declare(strict_types=1);

namespace App\Enums;

use JsonSerializable;
use Override;

/**
 * @phpstan-type VenueTypeCacheArray list<array{
 *      value: int,
 *      name: non-empty-string,
 *      css_class: non-empty-string,
 * }>
 */
enum VenueType: int implements JsonSerializable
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
     * Return an array of values needed by the View class to rended HTML, or to craft the Json response.
     *
     * Using an array instead of an Object allows caching with `json_decode()` which is more efficient than
     * `unserialize()`
     *
     * @return VenueTypeCacheArray
     */
    public static function getCacheArray(bool $isCafe, bool $isRestaurant, bool $isBar): array
    {
        $array = [];

        if ($isCafe) {
            $array[] = [
                'value' => self::Cafe->value,
                'name' => self::Cafe->name,
                'css_class' => self::Cafe->cssClass(),
            ];
        }

        if ($isRestaurant) {
            $array[] = [
                'value' => self::Restaurant->value,
                'name' => self::Restaurant->name,
                'css_class' => self::Restaurant->cssClass(),
            ];
        }

        if ($isBar) {
            $array[] = [
                'value' => self::Bar->value,
                'name' => self::Bar->name,
                'css_class' => self::Bar->cssClass(),
            ];
        }

        return $array;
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
     * @return non-empty-string
     */
    public function dbColumn(): string
    {
        return match ($this) {
            self::Cafe          => 'is_cafe',
            self::Restaurant    => 'is_restaurant',
            self::Bar           => 'is_bar',
        };
    }

    #[Override]
    public function jsonSerialize(): int
    {
        return $this->value;
    }
}
