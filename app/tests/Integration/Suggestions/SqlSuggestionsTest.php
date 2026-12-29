<?php

declare(strict_types=1);

namespace Tests\Integration\Suggestions;

use App\Suggestions\SqlSuggestions;
use PHPUnit\Framework\TestCase;
use Tests\Integration\TestDatabase;

final class SqlSuggestionsTest extends TestCase
{
    public function test_a_suggestion_is_kept_with_who_made_it_if_they_were_logged_in(): void
    {
        $postgresDatabase = TestDatabase::withEmptyTables();
        $sqlSuggestions = new SqlSuggestions($postgresDatabase);

        $sqlSuggestions->add(text: "The Dog's Café", appUserId: 7);
        $sqlSuggestions->add(text: 'The Cat', appUserId: null);

        $this->assertSame(
            [['user' => 7, 'text' => "The Dog's Café"], ['user' => 0, 'text' => 'The Cat']],
            TestDatabase::rows(
                database: $postgresDatabase,
                sql: 'SELECT coalesce(app_user_id, 0) AS "user", text FROM suggest ORDER BY id',
            ),
        );
    }
}
