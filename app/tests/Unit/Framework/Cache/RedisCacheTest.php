<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Cache;

use App\Framework\Cache\RedisCache;
use DateInterval;
use Generator;
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\InvalidArgumentException as SimpleCacheInvalidArgumentException;
use Redis;
use stdClass;

/**
 * RedisCache runs against an in-memory stand-in for Redis, so each test states what the cache does rather than which
 * Redis calls it makes.
 */
final class RedisCacheTest extends TestCase
{
    private RedisCache $redisCache;

    private int $factoryCalls = 0;

    /** @var array<string, string> Everything in the fake Redis database, keyed as Redis sees it */
    private array $stored = [];

    /** @var array<string, int> Seconds until expiry, for keys that have one */
    private array $expiries = [];

    /** @var array<int, mixed> */
    private array $clientOptions = [];

    #[Override]
    protected function setUp(): void
    {
        $redis = $this->fakeRedis();

        $this->redisCache = new RedisCache(function () use ($redis): Redis {
            ++$this->factoryCalls;
            return $redis;
        });
    }

    /**
     * @return Iterator<string, array{mixed}>
     */
    public static function valuesOfEveryType(): Iterator
    {
        $object = new stdClass();
        $object->name = 'value';
        yield 'string' => ['value'];
        yield 'numeric string' => ['5'];
        yield 'int' => [5];
        yield 'float' => [1.5];
        yield 'true' => [true];
        yield 'false' => [false];
        yield 'null' => [null];
        yield 'array' => [['a' => 1, 'b' => [2, 3]]];
        yield 'object' => [$object];
    }

    /**
     * @return Iterator<string, array{(DateInterval | int)}>
     */
    public static function oneHourTtls(): Iterator
    {
        yield 'seconds' => [3600];
        yield 'interval' => [new DateInterval('PT1H')];
    }

    /**
     * @return Iterator<string, array{(DateInterval | int)}>
     */
    public static function expiredTtls(): Iterator
    {
        $dateInterval = new DateInterval('PT1H');
        $dateInterval->invert = 1;
        yield 'zero' => [0];
        yield 'negative seconds' => [-1];
        yield 'negative interval' => [$dateInterval];
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function keysOutsideThePortablePsr16Set(): Iterator
    {
        yield 'empty' => [''];
        yield 'colon (reserved)' => ['a:b'];
        yield 'braces (reserved)' => ['a{b}'];
        yield 'parentheses (reserved)' => ['a(b)'];
        yield 'slash (reserved)' => ['a/b'];
        yield 'backslash (reserved)' => ['a\\b'];
        yield 'at sign (reserved)' => ['a@b'];
        yield 'space' => ['a b'];
        yield 'comma' => ['a,b'];
        yield 'hyphen' => ['a-b'];
        yield 'trailing newline' => ["a\n"];
        yield 'non-ASCII letter' => ['café'];
    }

    public function test_constructing_the_cache_does_not_connect(): void
    {
        $this->assertSame(0, $this->factoryCalls);
    }

    public function test_the_connection_is_made_once_on_first_use(): void
    {
        $this->assertFalse($this->redisCache->has('key1'));
        $this->assertFalse($this->redisCache->has('key2'));

        $this->assertSame(1, $this->factoryCalls);
    }

    public function test_the_client_is_told_not_to_serialize_because_the_cache_serializes_values_itself(): void
    {
        $this->assertNull($this->redisCache->get('key'));

        $this->assertSame(Redis::SERIALIZER_NONE, $this->clientOptions[Redis::OPT_SERIALIZER] ?? null);
    }

    public function test_a_missing_item_returns_the_default(): void
    {
        $this->assertNull($this->redisCache->get('missing'));
        $this->assertSame(
            'default',
            $this->redisCache->get('missing', 'default'),
        );
    }

    #[DataProvider('valuesOfEveryType')]
    public function test_a_stored_value_comes_back_with_its_type_intact(mixed $value): void
    {
        $this->assertTrue($this->redisCache->set('key', $value));

        $this->assertEquals(
            $value,
            $this->redisCache->get('key', 'default'),
        );
        $this->assertSame(
            get_debug_type($value),
            get_debug_type($this->redisCache->get('key', 'default')),
        );
    }

    public function test_an_item_set_without_a_ttl_never_expires(): void
    {
        $this->assertTrue($this->redisCache->set('key', 'value'));

        $this->assertSame([], $this->expiries);
    }

    #[DataProvider('oneHourTtls')]
    public function test_an_item_set_with_a_ttl_expires_after_it(int|DateInterval $ttl): void
    {
        $this->assertTrue($this->redisCache->set(
            key: 'key',
            value: 'value',
            ttl: $ttl,
        ));

        $this->assertSame('value', $this->redisCache->get('key'));
        $this->assertSame(['cache:key' => 3600], $this->expiries);
    }

    #[DataProvider('expiredTtls')]
    public function test_setting_an_item_with_a_ttl_of_zero_or_less_removes_it(int|DateInterval $ttl): void
    {
        $this->assertTrue($this->redisCache->set('key', 'old'));

        $this->assertTrue($this->redisCache->set(
            key: 'key',
            value: 'new',
            ttl: $ttl,
        ));

        $this->assertFalse($this->redisCache->has('key'));
    }

    public function test_deleting_an_item_removes_it(): void
    {
        $this->assertTrue($this->redisCache->set('key', 'value'));

        $this->assertTrue($this->redisCache->delete('key'));

        $this->assertFalse($this->redisCache->has('key'));
    }

    public function test_deleting_a_missing_item_succeeds(): void
    {
        $this->assertTrue($this->redisCache->delete('missing'));
    }

    public function test_has_reports_whether_an_item_is_stored(): void
    {
        $this->assertTrue($this->redisCache->set(key: 'key', value: null));

        $this->assertTrue($this->redisCache->has('key'));
        $this->assertFalse($this->redisCache->has('missing'));
    }

    public function test_clear_removes_every_cached_item_and_nothing_else_in_the_redis_database(): void
    {
        $this->stored['PHPREDIS_SESSION:abc'] = 'session data';
        $this->assertTrue($this->redisCache->set('key1', 'value'));
        $this->assertTrue($this->redisCache->set('key2', 'value'));

        $this->assertTrue($this->redisCache->clear());

        $this->assertFalse($this->redisCache->has('key1'));
        $this->assertFalse($this->redisCache->has('key2'));
        $this->assertSame(['PHPREDIS_SESSION:abc' => 'session data'], $this->stored);
    }

    public function test_get_multiple_returns_each_value_or_the_default(): void
    {
        $this->assertTrue($this->redisCache->set('key1', 'value1'));
        $this->assertTrue($this->redisCache->set(key: 'key3', value: 3));

        $expected = [
            'key1' => 'value1',
            'key2' => 'default',
            'key3' => 3,
        ];

        $this->assertSame(
            $expected,
            $this->redisCache->getMultiple(
                keys: ['key1', 'key2', 'key3'],
                default: 'default',
            ),
        );
        $this->assertSame(
            $expected,
            $this->redisCache->getMultiple(
                keys: $this->generate(['key1', 'key2', 'key3']),
                default: 'default',
            ),
        );
    }

    public function test_set_multiple_stores_every_value(): void
    {
        $this->assertTrue($this->redisCache->setMultiple(['key1' => 'value1', 'key2' => 2]));
        $this->assertTrue($this->redisCache->setMultiple($this->generate(['key3' => 'value3'])));

        $this->assertSame(
            ['key1' => 'value1', 'key2' => 2, 'key3' => 'value3'],
            $this->redisCache->getMultiple(['key1', 'key2', 'key3']),
        );
    }

    public function test_set_multiple_accepts_numeric_string_keys_that_php_stores_as_ints(): void
    {
        $this->assertTrue($this->redisCache->setMultiple(['123' => 'value']));

        $this->assertSame('value', $this->redisCache->get('123'));
    }

    #[DataProvider('oneHourTtls')]
    public function test_set_multiple_with_a_ttl_expires_every_item_after_it(int|DateInterval $ttl): void
    {
        $this->assertTrue($this->redisCache->setMultiple(
            values: ['key1' => 'value1', 'key2' => 'value2'],
            ttl: $ttl,
        ));

        $this->assertSame(
            ['cache:key1' => 3600, 'cache:key2' => 3600],
            $this->expiries,
        );
    }

    #[DataProvider('expiredTtls')]
    public function test_set_multiple_with_a_ttl_of_zero_or_less_removes_the_items(int|DateInterval $ttl): void
    {
        $this->assertTrue($this->redisCache->set('key1', 'old'));

        $this->assertTrue($this->redisCache->setMultiple(
            values: ['key1' => 'new', 'key2' => 'new'],
            ttl: $ttl,
        ));

        $this->assertSame([], $this->stored);
    }

    public function test_delete_multiple_removes_the_items_and_succeeds_when_some_were_missing(): void
    {
        $this->assertTrue($this->redisCache->set('key1', 'value'));
        $this->assertTrue($this->redisCache->set('key2', 'value'));
        $this->assertTrue($this->redisCache->set('kept', 'value'));

        $this->assertTrue($this->redisCache->deleteMultiple($this->generate(['key1', 'key2', 'missing'])));

        $this->assertSame(
            ['key1' => null, 'key2' => null, 'kept' => 'value'],
            $this->redisCache->getMultiple(['key1', 'key2', 'kept']),
        );
    }

    public function test_operations_on_no_keys_succeed(): void
    {
        $this->assertSame([], $this->redisCache->getMultiple([]));
        $this->assertTrue($this->redisCache->setMultiple([]));
        $this->assertTrue($this->redisCache->deleteMultiple([]));
    }

    public function test_keys_made_of_letters_digits_underscores_and_dots_are_accepted(): void
    {
        $key = 'AZaz09_.' . str_repeat(string: 'x', times: 100);

        $this->assertTrue($this->redisCache->set($key, 'value'));

        $this->assertSame('value', $this->redisCache->get($key));
    }

    #[DataProvider('keysOutsideThePortablePsr16Set')]
    public function test_keys_outside_the_portable_psr16_set_are_rejected(string $key): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        self::fail('It gave ' . get_debug_type($this->redisCache->get($key)));
    }

    public function test_get_with_an_illegal_key_is_refused(): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        self::fail('It gave ' . get_debug_type($this->redisCache->get('a:b')));
    }

    public function test_set_with_an_illegal_key_is_refused(): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        self::fail('It gave ' . get_debug_type($this->redisCache->set('a:b', 'value')));
    }

    public function test_delete_with_an_illegal_key_is_refused(): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        self::fail('It gave ' . get_debug_type($this->redisCache->delete('a:b')));
    }

    public function test_has_with_an_illegal_key_is_refused(): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        self::fail('It gave ' . get_debug_type($this->redisCache->has('a:b')));
    }

    public function test_get_multiple_with_an_illegal_key_is_refused(): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        self::fail('It gave ' . get_debug_type($this->redisCache->getMultiple(['key1', 'a:b'])));
    }

    public function test_get_multiple_with_a_key_that_is_no_string_is_refused(): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        // @phpstan-ignore argument.type (the int key is the illegal input)
        self::fail('It gave ' . get_debug_type($this->redisCache->getMultiple([1])));
    }

    public function test_set_multiple_with_an_illegal_key_is_refused(): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        self::fail('It gave ' . get_debug_type($this->redisCache->setMultiple(['key1' => 'value', 'a:b' => 'value'])));
    }

    public function test_delete_multiple_with_an_illegal_key_is_refused(): void
    {
        $this->expectException(SimpleCacheInvalidArgumentException::class);

        self::fail('It gave ' . get_debug_type($this->redisCache->deleteMultiple(['key1', 'a:b'])));
    }

    /**
     * A stand-in for the phpredis client, covering the calls RedisCache makes, backed by $stored and $expiries
     */
    private function fakeRedis(): Redis
    {
        $redis = self::createStub(Redis::class);

        $redis->method('setOption')->willReturnCallback(function (int $option, mixed $value): bool {
            $this->clientOptions[$option] = $value;
            return true;
        });

        $redis->method('get')->willReturnCallback(fn (string $key): string|false => $this->stored[$key] ?? false);

        $redis->method('set')->willReturnCallback(function (string $key, mixed $value, mixed $options = null): bool {
            $this->assertIsString($value);
            $this->stored[$key] = $value;
            unset($this->expiries[$key]);

            if (is_array($options) && isset($options['EX'])) {
                $this->assertIsInt($options['EX']);
                $this->expiries[$key] = $options['EX'];
            }

            return true;
        });

        $redis->method('mget')->willReturnCallback($this->fakeMget(...));
        $redis->method('mset')->willReturnCallback($this->fakeMset(...));

        $redis->method('expire')->willReturnCallback(function (string $key, int $seconds): bool {
            if (!isset($this->stored[$key])) {
                return false;
            }

            $this->expiries[$key] = $seconds;
            return true;
        });

        $redis->method('del')->willReturnCallback($this->fakeRemove(...));
        $redis->method('unlink')->willReturnCallback($this->fakeRemove(...));

        $redis->method('exists')->willReturnCallback(fn (string $key): int => (int) isset($this->stored[$key]));

        // Returns every match in one batch, then false once the cache has removed them, as phpredis does at the end
        $redis->method('scan')->willReturnCallback(function (mixed $iterator, string $pattern): array|false {
            $found = array_values(array_filter(
                array: array_keys($this->stored),
                callback: fn (string $key): bool => fnmatch($pattern, $key),
            ));

            return $found === []
                ? false
                : $found;
        });

        return $redis;
    }

    /**
     * @param list<string> $keys
     * @return list<string|false>
     */
    private function fakeMget(array $keys): array
    {
        return array_map(fn (string $key): string|false => $this->stored[$key] ?? false, $keys);
    }

    /**
     * @param array<string, string> $pairs
     */
    private function fakeMset(array $pairs): bool
    {
        foreach ($pairs as $key => $pair) {
            $this->stored[$key] = $pair;
            unset($this->expiries[$key]);
        }

        return true;
    }

    /**
     * @param list<string> $keys
     * @return int How many of the keys existed
     */
    private function fakeRemove(array $keys): int
    {
        $removed = 0;

        foreach ($keys as $key) {
            if (isset($this->stored[$key])) {
                unset($this->stored[$key], $this->expiries[$key]);
                ++$removed;
            }
        }

        return $removed;
    }

    /**
     * @template TKey
     * @template TValue
     * @param array<TKey, TValue> $items
     * @return Generator<TKey, TValue>
     */
    private function generate(array $items): Generator
    {
        yield from $items;
    }
}
