<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Framework\Session\CookieSenderInterface;
use Override;

/**
 * Records the cookies it is asked to send instead of sending them
 */
final class RecordingCookieSender implements CookieSenderInterface
{
    /** @var list<array{name: string, value: string, options: array<string, scalar>}> */
    public array $sentCookies = []; // @phpstan-ignore shipmonk.publicPropertyNotReadonly (a spy: send() appends to it)

    #[Override]
    public function send(string $name, string $value, array $options): void
    {
        $this->sentCookies[] = ['name' => $name, 'value' => $value, 'options' => $options];
    }
}
