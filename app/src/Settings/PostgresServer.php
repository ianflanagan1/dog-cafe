<?php

declare(strict_types=1);

namespace App\Settings;

use IanFlanagan\PhpResultType\Value;
use SensitiveParameter;

final readonly class PostgresServer implements Value
{
    private function __construct(
        public string $host,
        public int $port,
        public string $database,
        public string $user,
        #[SensitiveParameter]
        public string $password,
    ) {
    }

    public static function of(string $host, int $port, string $database, string $user, #[SensitiveParameter] string $password): self
    {
        return new self(
            host: $host,
            port: $port,
            database: $database,
            user: $user,
            password: $password,
        );
    }
}
