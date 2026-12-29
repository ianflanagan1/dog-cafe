<?php

declare(strict_types=1);

namespace App\Suggestions;

use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpDatabase\SqlNull;
use IanFlanagan\PhpDatabase\Statement;
use IanFlanagan\PhpResultType\Failure;
use Override;
use RuntimeException;

final readonly class SqlSuggestions implements Suggestions
{
    public function __construct(private PostgresDatabase $postgresDatabase)
    {
    }

    #[Override]
    public function add(string $text, ?int $appUserId): void
    {
        $result = $this->postgresDatabase->execute(Statement::of(
            sql: 'INSERT INTO suggest (app_user_id, text) VALUES (:user, :text)',
            parameters: ['user' => $appUserId ?? SqlNull::Null, 'text' => $text],
        ));

        if ($result instanceof Failure) {
            throw new RuntimeException("A suggestion broke the constraint {$result->error->constraint}");
        }
    }
}
