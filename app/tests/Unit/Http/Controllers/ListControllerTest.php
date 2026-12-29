<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Framework\Errors\NotFoundException;
use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Http\Controllers\ListController;
use App\Http\FormRequests\ListRequest;
use App\Services\ListVenuePageService;
use App\Towns\TownDirectory;
use IanFlanagan\PhpClock\FakeClock;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCachedTexts;
use Tests\Fakes\FakeTowns;
use Tests\Fakes\FakeVenues;
use Tests\Fakes\Instants;
use Tests\Fixtures\TownBuilder;

final class ListControllerTest extends TestCase
{
    public function test_the_json_list_for_an_unknown_town_is_not_found(): void
    {
        $fakeCachedTexts = new FakeCachedTexts([]);

        $this->expectException(NotFoundException::class);

        self::fail(
            'It gave ' . get_debug_type(new ListController()->listJson(
                listRequest: new ListRequest(new Request(
                    method: HttpMethod::GET,
                    target: '/api/v1/search-list/nowhere',
                    query: [],
                    parsedBody: [],
                    headers: [],
                    serverParams: [],
                )),
                townDirectory: new TownDirectory(
                    towns: new FakeTowns([TownBuilder::named(id: 1, name: 'Bath')->build()]),
                    cachedTexts: $fakeCachedTexts,
                ),
                listVenuePageService: new ListVenuePageService(
                    cachedTexts: $fakeCachedTexts,
                    venues: new FakeVenues([]),
                    clock: new FakeClock(Instants::utc('2026-01-09 14:30:15')),
                ),
                townStr: 'nowhere',
            )),
        );
    }
}
