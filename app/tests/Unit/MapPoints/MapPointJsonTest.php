<?php

declare(strict_types=1);

namespace Tests\Unit\MapPoints;

use App\Framework\Support\Json;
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
     * @return Iterator<string, array{non-empty-string, non-empty-string}>
     */
    public static function otherJson(): Iterator
    {
        yield 'not a list' => ['null', 'Not a number in a map point: null'];
        yield 'an unknown type' => ['[3,51.5,-0.1,"abc"]', 'Not a map point: [3,51.5,-0.1,"abc"]'];
        yield 'an unknown type with a count' => ['[3,51.5,-0.1,3]', 'Not a map point: [3,51.5,-0.1,3]'];
        yield 'a latitude that is no number' => ['[1,"51.5",-0.1,"abc"]', 'Not a number in a map point: "51.5"'];
        yield 'a single point without an id' => ['[1,51.5,-0.1,""]', 'Not a map point: [1,51.5,-0.1,""]'];
        yield 'a cluster of nothing' => ['[2,51.5,-0.1,0]', 'Not a map point: [2,51.5,-0.1,0]'];
        yield 'a cluster whose count is text' => ['[2,51.5,-0.1,"3"]', 'Not a map point: [2,51.5,-0.1,"3"]'];
        yield 'a cluster without bounds' => ['[2,51.5,-0.1,3]', 'Not a number in a map point: null'];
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
            flags: 0,
        ));

        $this->assertSame($json, Json::of(MapPointJson::encode($mapPoint)));
    }

    /**
     * @param non-empty-string $json
     * @param non-empty-string $message
     */
    #[DataProvider('otherJson')]
    public function test_anything_else_is_refused(string $json, string $message): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage($message);

        self::fail(
            'It gave ' . get_debug_type(MapPointJson::decode(json_decode(
                json: $json,
                associative: true,
                flags: 0,
            ))),
        );
    }
}
