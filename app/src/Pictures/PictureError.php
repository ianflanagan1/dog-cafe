<?php

declare(strict_types=1);

namespace App\Pictures;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why there is no picture.
 */
enum PictureError implements ResultErrorInterface
{
    /** Nothing could be downloaded */
    case NoAnswer;

    /** What was downloaded isn't a picture of a kind the site keeps */
    case UnknownType;
}
