<?php

declare(strict_types=1);

namespace Tests\Unit\Towns;

use App\Towns\Town;
use App\Towns\TownDirectory;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use Tests\Fakes\FakeTowns;
use Tests\Fixtures\TownBuilder;

final class TownDirectoryTest extends TestCase
{
    /** @var array<string, mixed> What the cache holds */
    private array $cached = [];

    /**
     * @return Iterator<non-empty-string, array{mixed}>
     */
    public static function unusableEntries(): Iterator
    {
        yield 'not JSON' => ['{'];
        yield 'not text' => [5];
        yield 'no towns' => ['[]'];
        yield 'a town without all its fields' => ['[{"id":1,"name":"Bath"}]'];
    }

    public function test_a_town_is_found_by_its_name_in_urls_whatever_the_case(): void
    {
        $townDirectory = new TownDirectory($this->fakeTowns(), $this->cacheHolding([]));

        $this->assertSame(2, $townDirectory->findByNameUrlLower('bATH')?->id);
        $this->assertNotInstanceOf(Town::class, $townDirectory->findByNameUrlLower('nowhere'));
    }

    public function test_towns_are_read_from_the_database_once_and_come_back_from_the_cache_the_same(): void
    {
        $fakeTowns = $this->fakeTowns();
        $townDirectory = new TownDirectory($fakeTowns, $this->cacheHolding([]));

        $read = $townDirectory->getAll();

        $this->assertSame(serialize($read), serialize($townDirectory->getAll()));
        $this->assertSame(1, $fakeTowns->reads);
    }

    public function test_the_default_town_is_london_from_the_cache_or_not(): void
    {
        $townDirectory = new TownDirectory($this->fakeTowns(), $this->cacheHolding([]));

        $this->assertSame('London', $townDirectory->getDefault()->name);
        $this->assertSame('London', $townDirectory->getDefault()->name);
    }

    #[DataProvider('unusableEntries')]
    public function test_a_cache_entry_that_is_no_list_of_towns_is_replaced(mixed $entry): void
    {
        $fakeTowns = $this->fakeTowns();
        $townDirectory = new TownDirectory(
            towns: $fakeTowns,
            cache: $this->cacheHolding(['townsList' => $entry, 'defaultTown' => $entry]),
        );

        $this->assertSame('London', $townDirectory->getDefault()->name);
        $this->assertCount(2, $townDirectory->getAll());
        $this->assertSame(1, $fakeTowns->reads);
    }

    private function fakeTowns(): FakeTowns
    {
        return new FakeTowns([
            TownBuilder::named(id: 3719, name: 'London')->withVenueCount(9)->build(),
            TownBuilder::named(id: 2, name: 'Bath')->build(),
        ]);
    }

    /**
     * @param array<string, mixed> $cached
     */
    private function cacheHolding(array $cached): CacheInterface
    {
        $this->cached = $cached;
        $cache = self::createStub(CacheInterface::class);
        $cache->method('get')->willReturnCallback(fn (string $key): mixed => $this->cached[$key] ?? null);
        $cache->method('set')->willReturnCallback(function (string $key, mixed $value): bool {
            $this->cached[$key] = $value;
            return true;
        });

        return $cache;
    }
}
