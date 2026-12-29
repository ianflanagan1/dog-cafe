<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Controllers;

use App\Framework\Database\Database;
use App\Framework\Database\GenericRepository;
use App\Framework\Errors\NotFoundException;
use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Http\Controllers\ListController;
use App\Http\FormRequests\ListRequest;
use App\Repositories\VenueRepository;
use App\Services\ListVenuePageService;
use App\Towns\TownDirectory;
use IanFlanagan\PhpClock\FakeClock;
use PDO;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;
use RuntimeException;
use Tests\Fakes\FakeTowns;
use Tests\Fakes\Instants;
use Tests\Fixtures\TownBuilder;

final class ListControllerTest extends TestCase
{
    public function test_the_json_list_for_an_unknown_town_is_not_found(): void
    {
        $cache = self::createStub(CacheInterface::class);

        $database = new Database(
            config: ['driver' => 'pgsql', 'host' => 'localhost', 'port' => 0, 'database' => 'test', 'user' => 'user', 'password' => 'pass'],
            pdoFactory: static fn (): PDO => throw new RuntimeException('The database should not be queried'),
        );
        $genericRepository = new GenericRepository($database);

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
                    cache: $cache,
                ),
                listVenuePageService: new ListVenuePageService(
                    cache: $cache,
                    venueRepository: new VenueRepository($genericRepository),
                    clock: new FakeClock(Instants::utc('2026-01-09 14:30:15')),
                ),
                townStr: 'nowhere',
            )),
        );
    }
}
