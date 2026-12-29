<?php

declare(strict_types=1);

namespace App\Settings;

use IanFlanagan\PhpResultType\Value;
use SensitiveParameter;

/**
 * What a login provider knows the app by. Both are empty where that login isn't set up.
 */
final readonly class OauthClient implements Value
{
    private function __construct(
        public string $id,
        #[SensitiveParameter]
        public string $secret,
    ) {
    }

    public static function of(string $id, #[SensitiveParameter] string $secret): self
    {
        return new self($id, $secret);
    }
}
