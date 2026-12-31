<?php

declare(strict_types=1);

namespace Tests\Integration\CachedTexts;

use App\CachedTexts\CachedTexts;
use App\CachedTexts\RedisCachedTexts;
use Closure;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeCachedTexts;
use Tests\Integration\TestRedis;

/**
 * What every CachedTexts promises.
 */
#[Group('integration')]
final class CachedTextsTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{Closure(): CachedTexts}>
     */
    public static function implementations(): Iterator
    {
        yield 'Redis' => [static fn (): CachedTexts => new RedisCachedTexts(TestRedis::database())];
        yield 'fake' => [static fn (): CachedTexts => new FakeCachedTexts([])];
    }

    /**
     * @param Closure(): CachedTexts $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_kept_text_is_found_exactly_under_its_key_alone(Closure $implementation): void
    {
        $cachedTexts = $implementation();
        $cachedTexts->keep(
            key: TestRedis::key('exact'),
            text: "Café \u{1F436}\n\0 ",
            seconds: 60,
        );

        $this->assertSame("Café \u{1F436}\n\0 ", $cachedTexts->find(TestRedis::key('exact')));
        $this->assertNull($cachedTexts->find(TestRedis::key('another')));
    }

    /**
     * @param Closure(): CachedTexts $implementation
     */
    #[DataProvider('implementations')]
    public function test_an_empty_text_is_kept_too(Closure $implementation): void
    {
        $cachedTexts = $implementation();
        $cachedTexts->keep(
            key: TestRedis::key('empty'),
            text: '',
            seconds: 60,
        );

        $this->assertSame('', $cachedTexts->find(TestRedis::key('empty')));
    }

    /**
     * @param Closure(): CachedTexts $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_text_takes_the_place_of_the_one_kept_before_it(Closure $implementation): void
    {
        $cachedTexts = $implementation();
        $cachedTexts->keep(
            key: TestRedis::key('replaced'),
            text: 'old',
            seconds: 60,
        );
        $cachedTexts->keep(
            key: TestRedis::key('replaced'),
            text: 'new',
            seconds: 60,
        );

        $this->assertSame('new', $cachedTexts->find(TestRedis::key('replaced')));
    }
}
