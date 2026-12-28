<?php

declare(strict_types=1);

namespace App\Framework\Support;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why an image was not downloaded.
 */
enum ImageError implements ResultErrorInterface
{
    case DownloadFailed;

    case TypeUnknown;

    case MoveFailed;
}
