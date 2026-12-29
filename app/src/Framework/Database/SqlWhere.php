<?php

declare(strict_types=1);

namespace App\Framework\Database;

final readonly class SqlWhere
{
    /**
     * The conditions a row must meet, all of them, and a value for each `?` in them, in the same order.
     *
     * @param list<non-empty-string> $statements
     * @param list<?scalar> $parameters
     */
    public function __construct(
        public array $statements,
        public array $parameters,
    ) {
    }

    /**
     * These conditions and one more.
     *
     * @param non-empty-string $statement
     * @param list<?scalar> $parameters
     */
    public function with(string $statement, array $parameters): self
    {
        return new self(
            statements: [...$this->statements, $statement],
            parameters: [...$this->parameters, ...$parameters],
        );
    }

    /**
     * The WHERE clause, or nothing where there are no conditions.
     */
    public function toSql(): string
    {
        if ($this->statements === []) {
            return '';
        }

        return 'WHERE ' . implode(' AND ', $this->statements);
    }
}
