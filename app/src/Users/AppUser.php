<?php

declare(strict_types=1);

namespace App\Users;

use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpResultType\Value;

/**
 * Someone with an account.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class AppUser implements Value
{
    /**
     * @param PosInt $id
     * @param non-empty-string|NoPicture $picture Its filename
     */
    private function __construct(
        public int $id,
        public string|NoPicture $picture,
    ) {
    }

    /**
     * @param PosInt $id
     * @param non-empty-string|NoPicture $picture
     */
    public static function of(int $id, string|NoPicture $picture): self
    {
        return new self($id, $picture);
    }
}
