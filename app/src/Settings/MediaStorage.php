<?php

declare(strict_types=1);

namespace App\Settings;

use IanFlanagan\PhpResultType\Value;

/**
 * Where runtime files, such as profile pictures, are kept.
 *
 * @phpstan-sealed LocalDisk|S3Bucket
 */
interface MediaStorage extends Value
{
}
