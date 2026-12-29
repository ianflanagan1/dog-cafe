<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Framework\Database\GenericRepository;
use App\Framework\Support\StandardTypes;
use App\Models\Town;
use Psr\SimpleCache\CacheInterface;
use RuntimeException;

/**
 * @phpstan-import-type PosInt from StandardTypes
 *
 * @phpstan-import-type TownFromDatabase from Town
 */

final readonly class TownRepository
{
    private const string CACHE_KEY_TOWNS_LIST = 'townsList';

    private const string CACHE_KEY_DEFAULT_TOWN = 'defaultTown';

    private const int DEFAULT_ID = 3719; // London

    public function __construct(
        private GenericRepository $genericRepository,
        private CacheInterface $cache,
    ) {
    }

    /**
     * @param PosInt $id
     */
    public function getById(int $id): Town
    {
        foreach ($this->getAllArrays() as $town) {
            if ($town['id'] === $id) {
                return Town::fromArray($town);
            }
        }

        throw new RuntimeException();
    }

    /**
     * @param non-empty-string $nameUrl
     */
    public function findByNameUrlLower(string $nameUrl): ?Town
    {
        $nameUrlLower = strtolower($nameUrl);

        foreach ($this->getAllArrays() as $town) {
            if ($town['name_url_lower'] === $nameUrlLower) {
                return Town::fromArray($town);
            }
        }

        return null;
    }

    /**
     * @return non-empty-list<Town>
     */
    public function getAll(): array
    {
        $towns = $this->getAllArrays();

        return array_map(Town::fromArray(...), $towns);
    }

    /**
     * Get the default Town (London)
     */
    public function getDefault(): Town
    {
        // Check cache first
        $town = $this->findFromCache(self::CACHE_KEY_DEFAULT_TOWN);

        // If found, decode and hydrate
        if ($town !== null) {
            $town = json_decode(
                json: $town,
                associative: true,
                flags: JSON_THROW_ON_ERROR,
            );
            /** @phpstan-var TownFromDatabase $town */
            return Town::fromArray($town);
        }

        // Otherwise, get from full towns list and write to cache
        $town = $this->getById(self::DEFAULT_ID);
        $this->saveToCache(self::CACHE_KEY_DEFAULT_TOWN, $town->toArray());

        return $town;
    }

    /**
     * @return non-empty-list<TownFromDatabase>
     */
    private function getAllArrays(): array
    {
        // Check cache first
        $cached = $this->findFromCache(self::CACHE_KEY_TOWNS_LIST);
        $towns = $cached === null
            ? null
            : json_decode(
                json: $cached,
                associative: true,
                flags: 0,
            );

        if (is_array($towns) && $towns !== [] && array_is_list($towns)) {
            /** @phpstan-var non-empty-list<TownFromDatabase> */
            return $towns;
        }

        // Otherwise, get from database and refresh cache
        $towns = $this->getAllArraysFromDatabase();
        $this->saveToCache(self::CACHE_KEY_TOWNS_LIST, $towns);

        return $towns;
    }

    /**
     * @return non-empty-list<TownFromDatabase>
     */
    private function getAllArraysFromDatabase(): array
    {
        $rows = $this->genericRepository->fetchRows(
            columns: 'id, name, name_url, name_url_lower, name_search, county, venue_count, lat, lng',
            table: Town::TABLE,
            where: 'venue_count > ?',
            parameter: 0,
            orderBy: 'venue_count DESC',
            limit: 0,
            offset: 0,
        );

        if ($rows === []) {
            throw new RuntimeException('The database has no town with a venue');
        }

        /** @var non-empty-list<TownFromDatabase> */
        $towns = array_map(
            callback: static fn (array $row): array => [...$row, 'lat' => (float) $row['lat'], 'lng' => (float) $row['lng']],
            array: $rows,
        );

        return $towns;
    }

    /**
     * @param non-empty-string $key
     * @return ?non-empty-string
     */
    private function findFromCache(string $key): ?string
    {
        $res = $this->cache->get($key);

        return is_string($res) && $res !== ''
            ? $res
            : null;
    }

    /**
     * @param non-empty-string $key
     * @param TownFromDatabase|list<TownFromDatabase> $input
     */
    private function saveToCache(string $key, array $input): void
    {
        $this->cache->set(
            key: $key,
            value: json_encode($input, JSON_THROW_ON_ERROR),
        );
    }
}
