<?php

declare(strict_types=1);

namespace Tests\Unit\Towns;

use App\Towns\Town;
use App\Towns\TownDirectory;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\FakeCachedTexts;
use Tests\Fakes\FakeTowns;
use Tests\Fixtures\TownBuilder;

final class TownDirectoryTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function unusableEntries(): Iterator
    {
        yield 'not JSON' => ['{'];
        yield 'no towns' => ['[]'];
        yield 'a town without all its fields' => ['[{"id":1,"name":"Bath"}]'];
    }

    public function test_a_town_is_found_by_its_name_in_urls_whatever_the_case(): void
    {
        $townDirectory = new TownDirectory($this->fakeTowns(), new FakeCachedTexts([]));

        $this->assertSame(2, $townDirectory->findByNameUrlLower('bATH')?->id);
        $this->assertNotInstanceOf(Town::class, $townDirectory->findByNameUrlLower('nowhere'));
    }

    public function test_towns_are_read_from_the_database_once_and_come_back_from_the_cache_the_same(): void
    {
        $fakeTowns = $this->fakeTowns();
        $townDirectory = new TownDirectory($fakeTowns, new FakeCachedTexts([]));

        $read = $townDirectory->getAll();

        $this->assertSame(serialize($read), serialize($townDirectory->getAll()));
        $this->assertSame(1, $fakeTowns->reads);
    }

    public function test_the_default_town_is_london_from_the_cache_or_not(): void
    {
        $townDirectory = new TownDirectory($this->fakeTowns(), new FakeCachedTexts([]));

        $this->assertSame('London', $townDirectory->getDefault()->name);
        $this->assertSame('London', $townDirectory->getDefault()->name);
    }

    #[DataProvider('unusableEntries')]
    public function test_a_cache_entry_that_is_no_list_of_towns_is_replaced(string $entry): void
    {
        $fakeTowns = $this->fakeTowns();
        $townDirectory = new TownDirectory(
            towns: $fakeTowns,
            cachedTexts: new FakeCachedTexts(['townsList' => $entry, 'defaultTown' => $entry]),
        );

        $this->assertSame('London', $townDirectory->getDefault()->name);
        $this->assertCount(2, $townDirectory->getAll()->items);
        $this->assertSame(1, $fakeTowns->reads);
    }

    public function test_the_default_town_has_a_cache_entry_of_its_own(): void
    {
        $fakeCachedTexts = new FakeCachedTexts([]);
        $london = new TownDirectory($this->fakeTowns(), $fakeCachedTexts)->getDefault();

        $townDirectory = new TownDirectory(
            towns: new FakeTowns([]),
            cachedTexts: new FakeCachedTexts(['defaultTown' => $fakeCachedTexts->find('defaultTown') ?? '']),
        );

        EqualityAssertion::assertEqual($london, $townDirectory->getDefault());
    }

    public function test_a_database_without_towns_is_an_error(): void
    {
        $this->expectException(RuntimeException::class);

        self::fail(
            'It gave ' . new TownDirectory(new FakeTowns([]), new FakeCachedTexts([]))->getAll()->size() . ' towns',
        );
    }

    public function test_a_database_without_the_default_town_is_an_error(): void
    {
        $fakeTowns = new FakeTowns([TownBuilder::named(id: 2, name: 'Bath')->build()]);
        $this->expectException(RuntimeException::class);

        self::fail('It gave ' . new TownDirectory($fakeTowns, new FakeCachedTexts([]))->getDefault()->name);
    }

    private function fakeTowns(): FakeTowns
    {
        return new FakeTowns([
            TownBuilder::named(id: 3719, name: 'London')->withVenueCount(9)->build(),
            TownBuilder::named(id: 2, name: 'Bath')->build(),
        ]);
    }
}
