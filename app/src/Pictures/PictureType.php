<?php

declare(strict_types=1);

namespace App\Pictures;

/**
 * The kinds of picture the site keeps, each by its file extension.
 */
enum PictureType: string
{
    case Jpeg = 'jpg';

    case Png = 'png';

    case Webp = 'webp';

    case Gif = 'gif';
}
