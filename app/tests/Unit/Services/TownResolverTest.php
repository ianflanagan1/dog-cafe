<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Framework\Routing\RouteNotFoundException;
use App\IpLocation\IpLocation;
use App\Services\TownGeoService;
use App\Services\TownResolver;
use App\Towns\TownDirectory;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCachedTexts;
use Tests\Fakes\FakeIpLocations;
use Tests\Fakes\FakeTowns;
use Tests\Fixtures\TownBuilder;

final class TownResolverTest extends TestCase
{
    private const string BRITISH_IP = '192.0.2.1';

    private const string FRENCH_IP = '192.0.2.2';

    /**
     * @return Iterator<non-empty-string, array{string, ?int<1, max>, ?non-empty-string, non-empty-string}>
     */
    public static function visitors(): Iterator
    {
        yield 'one who asks for a town' => ['york', 2, self::BRITISH_IP, 'York'];
        yield 'one whose browser remembers a town' => ['', 3, self::BRITISH_IP, 'York'];
        yield 'one whose browser remembers a town there no longer is' => ['', 99, self::BRITISH_IP, 'Bath'];
        yield 'a new one in Britain' => ['', null, self::BRITISH_IP, 'Bath'];
        yield 'a new one elsewhere' => ['', null, self::FRENCH_IP, 'London'];
        yield 'a new one nobody can place' => ['', null, '192.0.2.3', 'London'];
        yield 'a new one without an address' => ['', null, null, 'London'];
    }

    /**
     * @param ?int<1, max> $rememberedTownId
     * @param ?non-empty-string $ip
     */
    #[DataProvider('visitors')]
    public function test_a_visitor_gets_the_town_they_most_likely_want(string $townStr, ?int $rememberedTownId, ?string $ip, string $name): void
    {
        $this->assertSame(
            $name,
            $this->townResolver()->resolve(
                townStr: $townStr,
                rememberedTownId: $rememberedTownId,
                ip: $ip,
            )->name,
        );
    }

    public function test_a_town_that_does_not_exist_is_not_found(): void
    {
        $this->expectException(RouteNotFoundException::class);

        self::fail(
            'It gave ' . $this->townResolver()->resolve(
                townStr: 'nowhere',
                rememberedTownId: 2,
                ip: self::BRITISH_IP,
            )->name,
        );
    }

    private static function nearBathIn(string $countryCode): IpLocation
    {
        $result = IpLocation::fromIpApi(['countryCode' => $countryCode, 'lat' => 51.01, 'lon' => -2.36]);

        return $result instanceof Success
            ? $result->value
            : throw new LogicException('Not a location');
    }

    private function townResolver(): TownResolver
    {
        $townDirectory = new TownDirectory(
            towns: new FakeTowns([
                TownBuilder::named(id: 3719, name: 'London')->withLat(51.5)->build(),
                TownBuilder::named(id: 2, name: 'Bath')->withLat(51.0)->build(),
                TownBuilder::named(id: 3, name: 'York')->withLat(54.0)->build(),
            ]),
            cachedTexts: new FakeCachedTexts([]),
        );

        return new TownResolver(
            townGeoService: new TownGeoService($townDirectory),
            townDirectory: $townDirectory,
            ipLocations: new FakeIpLocations([
                self::BRITISH_IP => self::nearBathIn('GB'),
                self::FRENCH_IP  => self::nearBathIn('FR'),
            ]),
            log: new FakeLog(),
        );
    }
}
