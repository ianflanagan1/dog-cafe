<?php

declare(strict_types=1);

namespace Tests\Integration\IpLocation;

use App\IpLocation\IpApiLocations;
use App\IpLocation\IpLocationError;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Integration\TestWebServer;

#[Group('integration')]
final class IpApiLocationsTest extends TestCase
{
    private FakeLog $fakeLog;

    #[Override]
    protected function setUp(): void
    {
        $this->fakeLog = new FakeLog();
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string}>
     */
    public static function privateAddresses(): Iterator
    {
        yield 'this machine' => ['127.0.0.1'];
        yield 'this machine, by IPv6' => ['::1'];
        yield 'the first Docker network' => ['172.16.0.1'];
        yield 'a Docker network with a 2' => ['172.20.0.1'];
        yield 'the last Docker network' => ['172.31.0.1'];
        yield 'a home network' => ['192.168.1.20'];
        yield 'a large private network' => ['10.1.2.3'];
    }

    /**
     * @return Iterator<non-empty-string, array{non-empty-string}>
     */
    public static function publicAddresses(): Iterator
    {
        yield 'below the Docker networks' => ['172.15.0.1'];
        yield 'above the Docker networks' => ['172.32.0.1'];
        yield 'one that only contains a Docker network' => ['8.172.16.1'];
        yield 'beside the home networks' => ['192.169.1.20'];
        yield 'one that only contains a home network' => ['8.192.168.1'];
        yield 'beside the large private network' => ['101.1.2.3'];
        yield 'one that only contains a large private network' => ['8.10.1.2'];
    }

    public function test_an_address_is_asked_about_by_name_with_only_the_fields_that_are_read(): void
    {
        $result = $this->locations(status: 200, body: '{"countryCode":"{rest}","lat":55.9477,"lon":-3.1624}')->locate(
            '8.8.8.8',
        );

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame('8.8.8.8?fields=countryCode,lat,lon', $result->value->countryCode);
        $this->assertSame(55.9477, $result->value->lat);
        $this->assertSame(-3.1624, $result->value->lng);
        $this->assertSame([], $this->fakeLog->events);
    }

    public function test_an_api_that_refuses_gives_no_answer(): void
    {
        $result = $this->locations(status: 429, body: '{}')->locate('8.8.8.8');

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(IpLocationError::NoAnswer, $result->error);
        $this->assertSame([], $this->fakeLog->events);
    }

    /**
     * @param non-empty-string $ip
     */
    #[DataProvider('publicAddresses')]
    public function test_a_public_address_without_a_location_is_logged(string $ip): void
    {
        $result = $this->locations(status: 200, body: '{"message":"reserved range"}')->locate($ip);

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(IpLocationError::Unknown, $result->error);
        EqualityAssertion::assertEqual(
            expected: [LogEvent::of(
                level: LogLevel::Warning,
                message: 'An IP address has no location',
                fields: ['answer' => '{"message":"reserved range"}'],
            )],
            actual: $this->fakeLog->events,
        );
    }

    /**
     * @param non-empty-string $ip
     */
    #[DataProvider('privateAddresses')]
    public function test_a_private_address_without_a_location_is_no_surprise(string $ip): void
    {
        $result = $this->locations(status: 200, body: '{"message":"private range"}')->locate($ip);

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(IpLocationError::Unknown, $result->error);
        $this->assertSame([], $this->fakeLog->events);
    }

    private function locations(int $status, string $body): IpApiLocations
    {
        return new IpApiLocations(
            jsonApi: TestWebServer::jsonApi(new FakeLog()),
            apiUrl: TestWebServer::answering($status, $body),
            log: $this->fakeLog,
        );
    }
}
