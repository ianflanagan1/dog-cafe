<?php

declare(strict_types=1);

namespace Tests\Unit\Towns;

use App\Towns\TownCookie;
use IanFlanagan\PhpHttpServer\CookieTransport;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Requests;
use Tests\Fixtures\TownBuilder;

final class TownCookieTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{array<non-empty-string, string>, ?int}>
     */
    public static function headers(): Iterator
    {
        yield 'a town' => [['cookie' => 'a=b; town=3719'], 3719];
        yield 'no cookies' => [[], null];
        yield 'another cookie' => [['cookie' => 'a=3719'], null];
        yield 'no number' => [['cookie' => 'town=Bath'], null];
        yield 'more than a number' => [['cookie' => 'town=2x'], null];
        yield 'zero' => [['cookie' => 'town=0'], null];
        yield 'less than zero' => [['cookie' => 'town=-1'], null];
        yield 'nothing' => [['cookie' => 'town='], null];
    }

    /**
     * @param array<non-empty-string, string> $headers
     */
    #[DataProvider('headers')]
    public function test_a_requests_town_is_read_from_its_cookie(array $headers, ?int $townId): void
    {
        $this->assertSame(
            $townId,
            new TownCookie(CookieTransport::HttpsOnly)->townIdIn(Requests::get('/', $headers)),
        );
    }

    public function test_the_browser_is_to_keep_the_town_for_a_year(): void
    {
        $this->assertSame(
            'town=2; Max-Age=31536000; Path=/; Secure; HttpOnly; SameSite=Lax',
            new TownCookie(CookieTransport::HttpsOnly)->holding(TownBuilder::named(id: 2, name: 'Bath')->build())->text,
        );
    }
}
