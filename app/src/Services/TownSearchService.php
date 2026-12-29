<?php

declare(strict_types=1);

namespace App\Services;

use App\Towns\Town;
use App\Towns\TownDirectory;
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
     * @return list<Town>
     */
    public function search(string $query): array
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
            return [];
        }

        $results = [];

        foreach ($this->townDirectory->getAll() as $town) {
            if (str_starts_with($town->nameSearch, $prefix)) {
                $results[] = $town;
                if (count($results) >= self::SEARCH_MAX_RESULTS) {
                    break;
                }
            }
        }

        return $results;
    }
}
