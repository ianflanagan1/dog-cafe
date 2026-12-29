<?php

declare(strict_types=1);

namespace App\Settings;

use IanFlanagan\PhpResultType\ResultErrorInterface;

/**
 * Why the environment doesn't say enough to run the app, as what to do about it.
 */
enum SettingsError: string implements ResultErrorInterface
{
    case NoAppUrl = 'Set APP_URL';

    /** Never the cache's server instead, which deletes keys when it is full */
    case NoSessionRedisHost = 'Set SESSION_REDIS_HOST';
    case NoMediaUrl = 'Set MEDIA_URL';
    case UnknownMediaDriver = 'Set MEDIA_DRIVER to local or s3';
    case NoMediaBucket = 'Set MEDIA_S3_BUCKET, which MEDIA_DRIVER=s3 needs';
}
