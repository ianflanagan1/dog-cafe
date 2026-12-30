<?php

declare(strict_types=1);

namespace Tests\Unit\IpLocation;

use App\IpLocation\IpLocation;
use App\IpLocation\IpLocationError;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IpLocationTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{array<mixed>}>
     */
    public static function answersWithoutALocation(): Iterator
    {
        yield 'a failure' => [['status' => 'fail', 'message' => 'private range']];
        yield 'no country' => [['countryCode' => '', 'lat' => 55.9477, 'lon' => -3.1624]];
        yield 'no longitude' => [['countryCode' => 'GB', 'lat' => 55.9477]];
        yield 'a latitude that is text' => [['countryCode' => 'GB', 'lat' => '55.9477', 'lon' => -3.1624]];
        yield 'an infinite latitude' => [['countryCode' => 'GB', 'lat' => INF, 'lon' => -3.1624]];
    }

    public function test_an_answer_gives_the_country_and_the_coordinates(): void
    {
        $result = IpLocation::fromIpApi(['countryCode' => 'GB', 'lat' => 55.9477, 'lon' => -3.1624]);

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame('GB', $result->value->countryCode);
        $this->assertSame(55.9477, $result->value->lat);
        $this->assertSame(-3.1624, $result->value->lng);
    }

    public function test_a_coordinate_may_be_a_whole_number_which_json_gives_as_an_integer(): void
    {
        $result = IpLocation::fromIpApi(['countryCode' => 'GB', 'lat' => 51, 'lon' => 0]);

        $this->assertInstanceOf(Success::class, $result);
        $this->assertSame(51.0, $result->value->lat);
        $this->assertSame(0.0, $result->value->lng);
    }

    /**
     * @param array<mixed> $answer
     */
    #[DataProvider('answersWithoutALocation')]
    public function test_an_answer_without_the_whole_location_gives_none(array $answer): void
    {
        $result = IpLocation::fromIpApi($answer);

        $this->assertInstanceOf(Failure::class, $result);
        $this->assertSame(IpLocationError::Unknown, $result->error);
    }
}
