<?php

declare(strict_types=1);

namespace App\Settings;

use IanFlanagan\PhpResultType\Value;
use SensitiveParameter;

final readonly class RedisServer implements Value
{
    private function __construct(
        public string $host,
        public int $port,
        #[SensitiveParameter]
        public string $password,
    ) {
    }

    public static function of(string $host, int $port, #[SensitiveParameter] string $password): self
    {
        return new self(
            host: $host,
            port: $port,
            password: $password,
        );
    }
}
