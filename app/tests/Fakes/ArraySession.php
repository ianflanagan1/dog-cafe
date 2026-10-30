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

    public private(set) int $regenerations = 0;

    #[Override]
    public function close(): void
    {
    }

    #[Override]
    public function get(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    #[Override]
    public function regenerate(): void
    {
        ++$this->regenerations;
    }

    #[Override]
    public function destroy(): void
    {
        $this->values = [];
    }

    #[Override]
    public function put(string $key, mixed $value): void
    {
        $this->values[$key] = $value;
    }
}
