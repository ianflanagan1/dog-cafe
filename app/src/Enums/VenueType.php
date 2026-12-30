<?php

declare(strict_types=1);

namespace App\Enums;

use IanFlanagan\PhpValueCollections\ImmutableList;

enum VenueType: int
{
    case Cafe       = 1;
    case Restaurant = 2;
    case Bar        = 3;

    /**
     * The types that a comma-separated list names, whatever its case. A name of no type is left out.
     *
     * @return ImmutableList<self>
     */
    public static function fromCommaSeparatedString(string $names): ImmutableList
    {
        $cases = ImmutableList::fromArray(self::cases());

        return ImmutableList::fromArray(explode(',', strtolower($names)))->mapNotNull(
            static fn (string $name): ?self => $cases->find(
                static fn (self $case): bool => strtolower($case->name) === $name,
            ),
        );
    }

    /**
     * The types' values, one after another.
     *
     * No types give the values of all of them, since this is usually the desired search behaviour.
     *
     * @param ImmutableList<VenueType> $types
     */
    public static function typesToString(ImmutableList $types): string
    {
        return $types->isEmpty()
            ? '123'
            : ImmutableList::join(
                list: $types->map(static fn (self $type): string => (string) $type->value),
                separator: '',
            );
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
}
