<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Framework\Session\SessionInterface;
use Override;

/**
 * A session held in memory for the length of a test
 */
final class ArraySession implements SessionInterface
{
    /** @var array<string, mixed> */
    private array $values = [];

    private bool $active = false;

    #[Override]
    public function close(): void
    {
        $this->active = false;
    }

    #[Override]
    public function isActive(): bool
    {
        return $this->active;
    }

    #[Override]
    public function get(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    #[Override]
    public function regenerate(): bool
    {
        return true;
    }

    #[Override]
    public function destroy(): void
    {
        $this->values = [];
        $this->active = false;
    }

    #[Override]
    public function put(string $key, mixed $value): void
    {
        $this->values[$key] = $value;
        $this->active = true;
    }

    #[Override]
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }
}
