<?php

declare(strict_types=1);

namespace App\Settings;

/**
 * Each environment variable that the app reads.
 */
enum Variable: string
{
    case AppEnv = 'APP_ENV';
    case AppUrl = 'APP_URL';
    case DatabaseHost = 'DB_CORE_HOST';
    case DatabasePort = 'DB_CORE_PORT';
    case DatabaseName = 'POSTGRES_DB';
    case DatabaseUser = 'POSTGRES_USER';
    case DatabasePassword = 'POSTGRES_PASSWORD';
    case CacheRedisHost = 'REDIS_HOST';
    case CacheRedisPort = 'REDIS_PORT';
    case CacheRedisPassword = 'REDIS_PASSWORD';
    case SessionRedisHost = 'SESSION_REDIS_HOST';
    case SessionRedisPort = 'SESSION_REDIS_PORT';
    case SessionRedisPassword = 'SESSION_REDIS_PASSWORD';
    case SessionDomain = 'SESSION_DOMAIN';
    case SecureCookies = 'SESSION_SECURE_COOKIE';
    case MediaDriver = 'MEDIA_DRIVER';
    case MediaUrl = 'MEDIA_URL';
    case MediaS3Bucket = 'MEDIA_S3_BUCKET';
    case MediaS3Region = 'MEDIA_S3_REGION';
    case MediaS3Endpoint = 'MEDIA_S3_ENDPOINT';
    case GoogleClientId = 'GOOGLE_OAUTH_CLIENT_ID';
    case GoogleClientSecret = 'GOOGLE_OAUTH_CLIENT_SECRET';
    case DiscordClientId = 'DISCORD_CLIENT_ID';
    case DiscordClientSecret = 'DISCORD_CLIENT_SECRET';
}
