<?php

declare(strict_types=1);

namespace App\Towns;

use App\CachedTexts\CachedTexts;
use App\Framework\Support\Json;
use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpValueCollections\ImmutableList;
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

        return $this->getAll()->find(static fn (Town $town): bool => $town->nameUrlLower === $nameUrlLower);
    }

    /**
     * @param PosInt $id
     */
    public function findById(int $id): ?Town
    {
        return $this->getAll()->find(static fn (Town $town): bool => $town->id === $id);
    }

    /**
     * Those with the most venues first. There is always one.
     *
     * @return ImmutableList<Town>
     */
    public function getAll(): ImmutableList
    {
        $cached = $this->cached(self::CACHE_KEY_TOWNS_LIST);

        if (!$cached->isEmpty()) {
            return $cached;
        }

        $towns = $this->towns->withVenues();

        if ($towns->isEmpty()) {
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
        $cached = $this->cached(self::CACHE_KEY_DEFAULT_TOWN)->first();

        if ($cached instanceof Town) {
            return $cached;
        }

        $town = $this->getAll()->find(static fn (Town $town): bool => $town->id === self::DEFAULT_ID)
            ?? throw new RuntimeException('The database has no venue in the default town');
        $this->save(self::CACHE_KEY_DEFAULT_TOWN, ImmutableList::fromArray([$town]));

        return $town;
    }

    /**
     * The towns under the key. None when the cache holds no list of towns there.
     *
     * @param non-empty-string $key
     * @return ImmutableList<Town>
     */
    private function cached(string $key): ImmutableList
    {
        $cached = $this->cachedTexts->find($key);
        $json = $cached !== null
            ? json_decode(
                json: $cached,
                associative: null,
                flags: JSON_OBJECT_AS_ARRAY,
            )
            : null;

        if (!is_array($json) || !array_is_list($json)) {
            return ImmutableList::empty();
        }

        $towns = [];

        foreach ($json as $item) {
            $town = TownJson::decode($item);

            if (!$town instanceof Town) {
                return ImmutableList::empty();
            }

            $towns[] = $town;
        }

        return ImmutableList::fromArray($towns);
    }

    /**
     * @param non-empty-string $key
     * @param ImmutableList<Town> $towns
     */
    private function save(string $key, ImmutableList $towns): void
    {
        $this->cachedTexts->keep(
            key: $key,
            text: Json::of($towns->map(TownJson::encode(...))->items),
            seconds: self::CACHE_SECONDS,
        );
    }
}
