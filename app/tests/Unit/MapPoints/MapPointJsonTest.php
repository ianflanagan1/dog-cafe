<?php

declare(strict_types=1);

namespace Tests\Unit\MapPoints;

use App\MapPoints\MapPointJson;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class MapPointJsonTest extends TestCase
{
    /**
     * @return Iterator<string, array{non-empty-string}>
     */
    public static function points(): Iterator
    {
        yield 'single' => ['[1,51.5,-0.1,"abc"]'];
        yield 'cluster' => ['[2,51.5,-0.1,3,[51.4,-0.2,51.6,0.1]]'];
    }

    /**
     * @return Iterator<string, array{non-empty-string}>
     */
    public static function otherJson(): Iterator
    {
        yield 'not a list' => ['null'];
        yield 'an unknown type' => ['[3,51.5,-0.1,"abc"]'];
        yield 'a latitude that is no number' => ['[1,"51.5",-0.1,"abc"]'];
        yield 'a single point without an id' => ['[1,51.5,-0.1,""]'];
        yield 'a cluster of nothing' => ['[2,51.5,-0.1,0,[51.4,-0.2,51.6,0.1]]'];
        yield 'a cluster without bounds' => ['[2,51.5,-0.1,3]'];
    }

    /**
     * @param non-empty-string $json
     */
    #[DataProvider('points')]
    public function test_a_point_is_written_as_it_was_read(string $json): void
    {
        $mapPoint = MapPointJson::decode(json_decode(
            json: $json,
            associative: true,
            flags: JSON_THROW_ON_ERROR,
        ));

        $this->assertSame(
            $json,
            json_encode(MapPointJson::encode($mapPoint), JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @param non-empty-string $json
     */
    #[DataProvider('otherJson')]
    public function test_anything_else_is_refused(string $json): void
    {
        $this->expectException(UnexpectedValueException::class);

        self::fail(
            'It gave ' . get_debug_type(MapPointJson::decode(json_decode(
                json: $json,
                associative: true,
                flags: JSON_THROW_ON_ERROR,
            ))),
        );
    }
}
