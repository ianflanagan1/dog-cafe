<?php

declare(strict_types=1);

/** Unset and empty both fall back to the default */
$env = static function (string $name, string $default): string {
    $value = getenv($name);

    return $value === false || $value === ''
        ? $default
        : $value;
};

/** Unset, empty and whitespace-only all fail */
$requiredEnv = static function (string $name): string {
    $value = trim((string) getenv($name));

    return $value === ''
        ? throw new RuntimeException("Environment variable $name is required")
        : $value;
};

return [
    'app' => [
        'app_env'   => trim($env('APP_ENV', 'production')),
        'url'       => rtrim($requiredEnv('APP_URL'), '/'),
    ],
    'dbCore' => [
        'driver'    => trim($env('DB_CORE_DRIVER', 'pgsql')),
        'port'      => (int) trim($env('DB_CORE_PORT', '5432')),
        'host'      => trim($env('DB_CORE_HOST', 'dog-cafe-postgres')),
        'database'  => trim($env('POSTGRES_DB', 'admin')),
        'user'      => trim($env('POSTGRES_USER', 'admin')),
        'password'  => trim($env('POSTGRES_PASSWORD', '')),
    ],
    'redis' => [
        'host'      => trim($env('REDIS_HOST', 'dog-cafe-cache')),
        'port'      => (int) trim($env('REDIS_PORT', '6379')),
        'password'  => trim($env('REDIS_PASSWORD', '')),
    ],
    // Sessions have a server of their own, since the cache's deletes keys when it is full
    'sessionRedis' => [
        'host'      => $requiredEnv('SESSION_REDIS_HOST'),
        'port'      => (int) trim($env('SESSION_REDIS_PORT', '6379')),
        'password'  => trim($env('SESSION_REDIS_PASSWORD', '')),
    ],
    'session' => require __DIR__ . '/session.php',
    // Runtime files, such as profile pictures: on local disk (MEDIA_PATH) in dev, in an S3 bucket in production
    'media' => [
        'driver'     => $requiredEnv('MEDIA_DRIVER'),
        'url'        => rtrim($requiredEnv('MEDIA_URL'), '/'),
        's3Bucket'   => trim($env('MEDIA_S3_BUCKET', '')),
        's3Region'   => trim($env('MEDIA_S3_REGION', '')),
        // For an S3-compatible service other than AWS, e.g. Cloudflare R2. Empty means AWS
        's3Endpoint' => trim($env('MEDIA_S3_ENDPOINT', '')),
    ],
    'loginProviders' => [
        'googleClientId'        => trim($env('GOOGLE_OAUTH_CLIENT_ID', '')),
        'googleClientSecret'    => trim($env('GOOGLE_OAUTH_CLIENT_SECRET', '')),
        'discordClientId'       => trim($env('DISCORD_CLIENT_ID', '')),
        'discordClientSecret'   => trim($env('DISCORD_CLIENT_SECRET', '')),
    ],
];
