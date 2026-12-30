<?php

declare(strict_types=1);

namespace App\CachedTexts;

use App\Framework\Support\KnownGood;
use IanFlanagan\PhpRedis\RedisDatabase;
use IanFlanagan\PhpRedis\TimeToLive;
use Override;

final readonly class RedisCachedTexts implements CachedTexts
{
    private const string PREFIX = 'cache:';

    public function __construct(private RedisDatabase $redisDatabase)
    {
    }

    #[Override]
    public function find(string $key): ?string
    {
        return $this->redisDatabase->get(self::PREFIX . $key);
    }

    #[Override]
    public function keep(string $key, string $text, int $seconds): void
    {
        $this->redisDatabase->set(
            key: self::PREFIX . $key,
            value: $text,
            expiry: KnownGood::value(TimeToLive::fromSeconds($seconds)),
        );
    }
}
