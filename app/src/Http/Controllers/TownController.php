<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Http\Controller;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Get;
use App\Http\FormRequests\SearchTownRequest;
use App\Models\Town;
use App\Services\TownSearchService;

/**
 * @phpstan-import-type SearchTownValidated from SearchTownRequest
 */
final readonly class TownController extends Controller
{
    #[Get(path: '/api/v1/search-town')]
    /**
     * Return a list of towns matching a text search query.
     */
    public function searchTown(SearchTownRequest $searchTownRequest, TownSearchService $townSearchService): Response
    {
        /** @var SearchTownValidated */
        $validated = $searchTownRequest->validate();

        return Response::json(
            status: 200,
            content: [
                // Name in URLs, name, county, venue count
                'results' => array_map(
                    callback: static fn (Town $town): array => [$town->nameUrl, $town->name, $town->county, $town->venueCount],
                    array: $townSearchService->search($validated['search']),
                ),
            ],
        );
    }
}
