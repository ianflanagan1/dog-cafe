<?php

declare(strict_types=1);

namespace App\Pictures;

use finfo;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;

/**
 * A picture in memory.
 */
final readonly class Picture implements Value
{
    private function __construct(
        public string $bytes,
        public PictureType $pictureType,
    ) {
    }

    /**
     * The picture that the bytes are, whatever their sender called them. Fails for any but the kinds the site keeps.
     *
     * @return Success<self>|Failure<PictureError>
     */
    public static function fromBytes(string $bytes): Success|Failure
    {
        $pictureType = match (new finfo(FILEINFO_MIME_TYPE)->buffer($bytes)) {
            'image/jpeg' => PictureType::Jpeg,
            'image/png'  => PictureType::Png,
            'image/webp' => PictureType::Webp,
            'image/gif'  => PictureType::Gif,
            default      => null,
        };

        return $pictureType instanceof PictureType
            ? Success::of(new self($bytes, $pictureType))
            : Failure::of(PictureError::UnknownType);
    }
}
