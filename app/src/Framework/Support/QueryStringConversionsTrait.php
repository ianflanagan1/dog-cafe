<?php

declare(strict_types=1);

namespace App\Framework\Support;

trait QueryStringConversionsTrait
{
    /**
     * @param string $names
     * @return list<self>
     */
    public static function fromCommaSeparatedString(string $names): array
    {
        if ($names === '') {
            return [];
        }

        $cases = [];
        $validNames = array_map(strtolower(...), array_column(self::cases(), 'name'));

        foreach (explode(',', strtolower($names)) as $name) {
            $index = array_search($name, $validNames, true);

            if ($index !== false) {
                $cases[] = self::cases()[$index];
            }
        }

        return $cases;
    }
}
