<?php

declare(strict_types=1);

namespace App\CachedTexts;

use IanFlanagan\PhpRedis\RedisDatabase;
use IanFlanagan\PhpRedis\TimeToLive;
use IanFlanagan\PhpResultType\Success;
use LogicException;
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
        $result = TimeToLive::fromSeconds($seconds);

        $this->redisDatabase->set(
            key: self::PREFIX . $key,
            value: $text,
            expiry: $result instanceof Success
                ? $result->value
                : throw new LogicException("A cached text can't be kept for {$seconds} seconds"),
        );
    }
}
