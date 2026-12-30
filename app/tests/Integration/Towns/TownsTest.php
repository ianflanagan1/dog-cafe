<?php

declare(strict_types=1);

namespace Tests\Integration\Towns;

use App\Towns\SqlTowns;
use App\Towns\Town;
use App\Towns\TownJson;
use App\Towns\Towns;
use Closure;
use IanFlanagan\PhpDatabase\Statement;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeTowns;
use Tests\Fixtures\TownBuilder;
use Tests\Integration\TestDatabase;

/**
 * What every Towns promises.
 */
final class TownsTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{Closure(list<Town>): Towns}>
     */
    public static function implementations(): Iterator
    {
        yield 'SQL' => [self::sqlTowns(...)];
        yield 'fake' => [self::fakeTowns(...)];
    }

    /**
     * @param Closure(list<Town>): Towns $implementation
     */
    #[DataProvider('implementations')]
    public function test_the_towns_with_a_venue_are_given_whole_those_with_the_most_first(Closure $implementation): void
    {
        $bath = TownBuilder::named(id: 1, name: 'Bath')->withVenueCount(3)->build();
        $empty = TownBuilder::named(id: 2, name: 'Nowhere')->withVenueCount(0)->build();
        $london = TownBuilder::named(id: 3, name: 'London')->withVenueCount(200)->build();

        $this->assertSame(
            [TownJson::encode($london), TownJson::encode($bath)],
            array_map(
                callback: TownJson::encode(...),
                array: $implementation([$bath, $empty, $london])->withVenues(),
            ),
        );
    }

    /**
     * @param list<Town> $towns
     */
    private static function sqlTowns(array $towns): Towns
    {
        $postgresDatabase = TestDatabase::withEmptyTables();

        foreach ($towns as $town) {
            $result = $postgresDatabase->execute(Statement::of(
                sql: 'INSERT INTO town (id, name, name_url, name_url_lower, name_search, county, venue_count, lat, lng)
                    OVERRIDING SYSTEM VALUE
                    VALUES (:id, :name, :name_url, :name_url_lower, :name_search, :county, :venue_count, :lat, :lng)',
                parameters: TownJson::encode($town),
            ));

            if (!$result instanceof Success) {
                throw new LogicException('The town was not saved');
            }
        }

        return new SqlTowns($postgresDatabase);
    }

    /**
     * @param list<Town> $towns
     */
    private static function fakeTowns(array $towns): Towns
    {
        return new FakeTowns($towns);
    }
}
