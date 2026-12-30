<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use AllowDynamicProperties;
use RuntimeException;

/**
 * Keeps what is written to PHP's own streams, such as php://stdout, instead of writing it, since PHPUnit needs its own
 * standard output. PHP sets a property of its own, context, on each object it builds.
 */
#[AllowDynamicProperties]
final class RecordedStreams
{
    /** @var array<int|string, string> What each stream was given, by its name */
    public private(set) static array $written = [];

    private string $stream = '';

    public static function register(): void
    {
        self::$written = [];
        stream_wrapper_unregister('php');
        stream_wrapper_register('php', self::class);
    }

    public static function unregister(): void
    {
        stream_wrapper_restore('php');
    }

    public function stream_open(string $path): bool
    {
        $this->stream = $path;

        return true;
    }

    /**
     * What stream_select() waits for: a handle that is always ready.
     *
     * @return resource
     */
    public function stream_cast(): mixed
    {
        $ready = fopen('/dev/null', 'w');

        return $ready === false
            ? throw new RuntimeException("Can't open /dev/null")
            : $ready;
    }

    public function stream_write(string $data): int
    {
        self::$written[$this->stream] = (self::$written[$this->stream] ?? '') . $data;

        return strlen($data);
    }
}
