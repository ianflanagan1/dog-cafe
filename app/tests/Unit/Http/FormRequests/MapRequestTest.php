<?php

declare(strict_types=1);

namespace Tests\Unit\Http\FormRequests;

use App\Enums\OpeningFilter;
use App\Framework\Http\HttpMethod;
use App\Framework\Http\Request;
use App\Http\FormRequests\MapRequest;
use PHPUnit\Framework\TestCase;

final class MapRequestTest extends TestCase
{
    public function test_open_now_asks_for_open_venues_whatever_its_value(): void
    {
        $this->assertSame(
            ['types' => [], 'open_now' => OpeningFilter::OpenNow],
            $this->validated(['open_now' => '']),
        );
        $this->assertSame(
            ['types' => [], 'open_now' => OpeningFilter::OpenNow],
            $this->validated(['open_now' => '0']),
        );
    }

    public function test_venues_are_shown_whenever_they_open_when_open_now_is_left_out(): void
    {
        $this->assertSame(
            ['types' => [], 'open_now' => OpeningFilter::AnyTime],
            $this->validated(query: []),
        );
    }

    /**
     * @param array<string, string> $query
     * @return array<string, mixed>
     */
    private function validated(array $query): array
    {
        return new MapRequest(new Request(
            method: HttpMethod::GET,
            target: '/map',
            query: $query,
            parsedBody: [],
            headers: [],
            serverParams: [],
        ))->validate();
    }
}
