<?php

declare(strict_types=1);

namespace App\Towns;

use App\Framework\Database\Columns;
use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpDatabase\Row;
use IanFlanagan\PhpDatabase\Statement;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;
use RuntimeException;

final readonly class SqlTowns implements Towns
{
    public function __construct(private PostgresDatabase $postgresDatabase)
    {
    }

    #[Override]
    public function withVenues(): ImmutableList
    {
        $result = $this->postgresDatabase->query(Statement::of(
            sql: 'SELECT id, name, name_url, name_url_lower, name_search, county, venue_count, lat, lng
                FROM town
                WHERE venue_count > 0
                ORDER BY venue_count DESC',
            parameters: [],
        ));

        return $result instanceof Failure
            ? throw new RuntimeException("Reading towns broke the constraint {$result->error->constraint}")
            : ImmutableList::fromArray($result->value)->map(self::town(...));
    }

    private static function town(Row $row): Town
    {
        return Town::of(
            id: Columns::id($row, 'id'),
            name: Columns::text($row, 'name'),
            nameUrl: Columns::text($row, 'name_url'),
            nameUrlLower: Columns::text($row, 'name_url_lower'),
            nameSearch: Columns::text($row, 'name_search'),
            county: Columns::text($row, 'county'),
            venueCount: Columns::integer($row, 'venue_count'),
            lat: Columns::float($row, 'lat'),
            lng: Columns::float($row, 'lng'),
        );
    }
}
