<?php

declare(strict_types=1);

namespace App\Services;

use App\Towns\Town;
use App\Towns\TownDirectory;
use IanFlanagan\PhpValueCollections\ImmutableList;
use RuntimeException;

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
     * @return ImmutableList<Town>
     */
    public function search(string $query): ImmutableList
    {
        $letters = preg_replace(
            pattern: '/[^a-zA-Z]+/',
            replacement: '',
            subject: $query,
        );
        //  ^       Not
        //  a-zA-Z  Letter
        //  +       One or more such characters

        if ($letters === null) {
            throw new RuntimeException();
        }

        $prefix = strtolower($letters);

        if ($prefix === '') {
            return ImmutableList::empty();
        }

        return $this->townDirectory->getAll()
            ->filter(static fn (Town $town): bool => str_starts_with($town->nameSearch, $prefix))
            ->take(self::SEARCH_MAX_RESULTS);
    }
}
