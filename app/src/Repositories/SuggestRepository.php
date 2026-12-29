<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Framework\Database\Database;
use App\Framework\Session\Auth;
use RuntimeException;

final readonly class SuggestRepository
{
    public function __construct(
        private Database $database,
        private Auth $auth,
    ) {
    }

    public function add(string $text): void
    {
        $rows = $this->database->action(
            sql: 'INSERT INTO suggest (app_user_id, text)
            VALUES (?, ?)',
            values: [
                $this->auth->id(),
                $text
            ],
        );

        if ($rows === 0) {
            throw new RuntimeException('The suggestion was not saved');
        }
    }
}
