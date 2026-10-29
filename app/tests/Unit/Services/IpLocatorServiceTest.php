<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Framework\HttpClient\HttpClientInterface;
use App\Services\IpLocatorService;
use PHPUnit\Framework\TestCase;

final class IpLocatorServiceTest extends TestCase
{
    public function test_a_located_ip_gives_its_country_and_coordinates_as_lat_and_lng(): void
    {
        $httpClient = self::createStub(HttpClientInterface::class);
        $httpClient->method('getJson')->willReturn(['countryCode' => 'GB', 'lat' => 55.9477, 'lon' => -3.1624]);

        $this->assertSame(
            ['countryCode' => 'GB', 'lat' => 55.9477, 'lng' => -3.1624],
            new IpLocatorService($httpClient)->find('192.41.114.226'),
        );
    }

    public function test_a_response_without_coordinates_locates_nothing(): void
    {
        $httpClient = self::createStub(HttpClientInterface::class);
        $httpClient->method('getJson')->willReturn(['status' => 'fail', 'message' => 'private range']);

        $this->assertNull(new IpLocatorService($httpClient)->find('127.0.0.1'));
    }

    public function test_a_failed_request_locates_nothing(): void
    {
        $httpClient = self::createStub(HttpClientInterface::class);
        $httpClient->method('getJson')->willReturn(false);

        $this->assertNull(new IpLocatorService($httpClient)->find('192.41.114.226'));
    }
}
