<?php

declare(strict_types=1);

namespace App\Models;

use App\Framework\Database\Model;
use App\Framework\Support\StandardTypes;

/**
 * @phpstan-import-type PosInt from StandardTypes
 *
 * @phpstan-type AppUserArray array{
 *     id: PosInt,
 *     picture: ?non-empty-string
 * }
 */
final class AppUser extends Model
{
    public const string TABLE = 'app_user';

    /**
     * @param PosInt $id
     * @param ?non-empty-string $picture
     */
    public function __construct(
        public readonly int $id,
        public readonly ?string $picture,
    ) {
    }

    /**
     * @param AppUserArray $array
     */
    public static function fromArray(array $array): self
    {
        return new self(
            id:         $array['id'],
            picture:    $array['picture'],
        );
    }
}
