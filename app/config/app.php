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
        'port'      => (int) trim($env('DB_CORE_PORT', '5432')),
        'host'      => trim($env('DB_CORE_HOST', 'dog-cafe-postgres')),
        'database'  => trim($env('POSTGRES_DB', 'admin')),
        'user'      => trim($env('POSTGRES_USER', 'admin')),
        'password'  => trim($env(name: 'POSTGRES_PASSWORD', default: '')),
    ],
    'redis' => [
        'host'      => trim($env('REDIS_HOST', 'dog-cafe-cache')),
        'port'      => (int) trim($env('REDIS_PORT', '6379')),
        'password'  => trim($env(name: 'REDIS_PASSWORD', default: '')),
    ],
    // Sessions have a server of their own, since the cache's deletes keys when it is full
    'sessionRedis' => [
        'host'      => $requiredEnv('SESSION_REDIS_HOST'),
        'port'      => (int) trim($env('SESSION_REDIS_PORT', '6379')),
        'password'  => trim($env(name: 'SESSION_REDIS_PASSWORD', default: '')),
    ],
    'cookies' => [
        // An empty domain keeps the session's cookie to the host that set it
        'domain'    => trim($env(name: 'SESSION_DOMAIN', default: '')),
        'httpsOnly' => filter_var(
            value: $env('SESSION_SECURE_COOKIE', 'true'),
            filter: FILTER_VALIDATE_BOOL,
        ),
    ],
    'session' => require __DIR__ . '/session.php',
    // Runtime files, such as profile pictures: on local disk (MEDIA_PATH) in dev, in an S3 bucket in production
    'media' => [
        'driver'     => $requiredEnv('MEDIA_DRIVER'),
        'url'        => rtrim($requiredEnv('MEDIA_URL'), '/'),
        's3Bucket'   => trim($env(name: 'MEDIA_S3_BUCKET', default: '')),
        's3Region'   => trim($env(name: 'MEDIA_S3_REGION', default: '')),
        // For an S3-compatible service other than AWS, e.g. Cloudflare R2. Empty means AWS
        's3Endpoint' => trim($env(name: 'MEDIA_S3_ENDPOINT', default: '')),
    ],
    'loginProviders' => [
        'googleClientId'        => trim($env(name: 'GOOGLE_OAUTH_CLIENT_ID', default: '')),
        'googleClientSecret'    => trim($env(name: 'GOOGLE_OAUTH_CLIENT_SECRET', default: '')),
        'discordClientId'       => trim($env(name: 'DISCORD_CLIENT_ID', default: '')),
        'discordClientSecret'   => trim($env(name: 'DISCORD_CLIENT_SECRET', default: '')),
    ],
];
