<?php

declare(strict_types=1);

namespace App\Towns;

use App\CachedTexts\CachedTexts;
use App\Framework\Support\StandardTypes;
use RuntimeException;

/**
 * Looks up the towns with a venue, which it keeps in the cache.
 *
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class TownDirectory
{
    private const string CACHE_KEY_TOWNS_LIST = 'townsList';

    private const string CACHE_KEY_DEFAULT_TOWN = 'defaultTown';

    private const int CACHE_SECONDS = 31_536_000; // 1 year

    private const int DEFAULT_ID = 3719; // London

    public function __construct(
        private Towns $towns,
        private CachedTexts $cachedTexts,
    ) {
    }

    /**
     * @param non-empty-string $nameUrl Whatever its case
     */
    public function findByNameUrlLower(string $nameUrl): ?Town
    {
        $nameUrlLower = strtolower($nameUrl);

        return array_find($this->getAll(), static fn (Town $town): bool => $town->nameUrlLower === $nameUrlLower);
    }

    /**
     * @param PosInt $id
     */
    public function findById(int $id): ?Town
    {
        return array_find($this->getAll(), static fn (Town $town): bool => $town->id === $id);
    }

    /**
     * Those with the most venues first.
     *
     * @return non-empty-list<Town>
     */
    public function getAll(): array
    {
        $cached = $this->cached(self::CACHE_KEY_TOWNS_LIST);

        if ($cached !== []) {
            return $cached;
        }

        $towns = $this->towns->withVenues();

        if ($towns === []) {
            throw new RuntimeException('The database has no town with a venue');
        }

        $this->save(self::CACHE_KEY_TOWNS_LIST, $towns);

        return $towns;
    }

    /**
     * London, kept apart from the rest since it is asked for more than any other.
     */
    public function getDefault(): Town
    {
        $cached = $this->cached(self::CACHE_KEY_DEFAULT_TOWN);

        if ($cached !== []) {
            return $cached[0];
        }

        $town = array_find($this->getAll(), static fn (Town $town): bool => $town->id === self::DEFAULT_ID)
            ?? throw new RuntimeException('The database has no venue in the default town');
        $this->save(self::CACHE_KEY_DEFAULT_TOWN, [$town]);

        return $town;
    }

    /**
     * The towns under the key. None when the cache holds no list of towns there.
     *
     * @param non-empty-string $key
     * @return list<Town>
     */
    private function cached(string $key): array
    {
        $cached = $this->cachedTexts->find($key);
        $json = $cached !== null
            ? json_decode(
                json: $cached,
                associative: true,
                flags: 0,
            )
            : null;

        if (!is_array($json) || !array_is_list($json)) {
            return [];
        }

        $towns = [];

        foreach ($json as $item) {
            $town = TownJson::decode($item);

            if (!$town instanceof Town) {
                return [];
            }

            $towns[] = $town;
        }

        return $towns;
    }

    /**
     * @param non-empty-string $key
     * @param non-empty-list<Town> $towns
     */
    private function save(string $key, array $towns): void
    {
        $this->cachedTexts->keep(
            key: $key,
            text: json_encode(
                value: array_map(TownJson::encode(...), $towns),
                flags: JSON_THROW_ON_ERROR,
            ),
            seconds: self::CACHE_SECONDS,
        );
    }
}
