<?php

declare(strict_types=1);

namespace App\Framework\Database;

use Override;
use Stringable;

final class SqlWhere implements Stringable
{
    /**
     * @param list<non-empty-string> $statements
     * @param list<?scalar> $parameters
     */
    public function __construct(
        private array $statements,
        private array $parameters,
    ) {
    }

    #[Override]
    public function __toString(): string
    {
        return $this->getString();
    }

    /**
     * @param non-empty-string $statement
     * @return void
     */
    public function addStatement(string $statement): void
    {
        $this->statements[] = $statement;
    }

    /**
     * @param ?scalar $parameter
     * @return void
     */
    public function addParameter(bool|float|int|string|null $parameter): void
    {
        $this->parameters[] = $parameter;
    }

    public function getString(): string
    {
        if ($this->statements === []) {
            return '';
        }

        return 'WHERE ' . implode(' AND ', $this->statements);
    }

    /**
     * @return list<?scalar>
     */
    public function getParameters(): array
    {
        return $this->parameters;
    }
}
