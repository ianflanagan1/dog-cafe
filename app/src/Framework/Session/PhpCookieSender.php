<?php

declare(strict_types=1);

namespace App\Framework\Session;

use Override;

final class PhpCookieSender implements CookieSenderInterface
{
    #[Override]
    public function send(string $name, string $value, array $options): void
    {
        setcookie(
            name: $name,
            value: $value,
            expires_or_options: $options,
        );
    }
}
