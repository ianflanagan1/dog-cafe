<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\ApiResponse;
use App\Http\ErrorResponses;
use App\Input\InputErrors;
use App\Input\InputText;
use App\Services\TownSearchService;
use App\Towns\Town;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;

final readonly class TownController
{
    private const int LONGEST_SEARCH = 100;

    public function __construct(
        private ErrorResponses $errorResponses,
        private TownSearchService $townSearchService,
    ) {
    }

    /**
     * Return a list of towns matching a text search query.
     */
    public function searchTown(WebRequest $webRequest): WebResponse
    {
        $result = InputText::required(
            requestFields: $webRequest->query(),
            name: 'search',
            longest: self::LONGEST_SEARCH,
        );

        if ($result instanceof Failure) {
            return $this->errorResponses->invalidInput(
                webRequest: $webRequest,
                inputErrors: InputErrors::among(ImmutableList::fromArray([$result])),
            );
        }

        return ApiResponse::of(
            responseStatus: ResponseStatus::Ok,
            content: [
                // Name in URLs, name, county, venue count
                'results' => $this->townSearchService->search($result->value)
                    ->map(
                        static fn (Town $town): array => [$town->nameUrl, $town->name, $town->county, $town->venueCount],
                    )
                    ->items,
            ],
        );
    }
}
