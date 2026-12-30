<?php

declare(strict_types=1);

namespace App\Services;

use App\Towns\Town;
use App\Towns\TownDirectory;
use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * Service for searching towns by name prefix.
 */
final readonly class TownSearchService
{
    private const int SEARCH_MAX_RESULTS = 5;

    public function __construct(private TownDirectory $townDirectory)
    {
    }

    /**
     * The first few towns whose name starts with the query's letters, whatever else it holds. None when it has no letter.
     *
     * @return ImmutableList<Town>
     */
    public function search(string $query): ImmutableList
    {
        $letters = ImmutableList::fromArray(str_split($query))
            ->filter(static fn (string $character): bool => ctype_alpha($character));
        $prefix = strtolower(ImmutableList::join(list: $letters, separator: ''));

        if ($prefix === '') {
            return ImmutableList::empty();
        }

        return $this->townDirectory->getAll()
            ->filter(static fn (Town $town): bool => str_starts_with($town->nameSearch, $prefix))
            ->take(self::SEARCH_MAX_RESULTS);
    }
}
