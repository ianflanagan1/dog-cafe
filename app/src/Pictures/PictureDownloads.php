<?php

declare(strict_types=1);

namespace App\Pictures;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;

/**
 * Pictures on other sites.
 */
interface PictureDownloads
{
    /**
     * The picture at the address. Fails when there is none.
     *
     * @return Success<Picture>|Failure<PictureError>
     */
    public function download(string $url): Success|Failure;
}
