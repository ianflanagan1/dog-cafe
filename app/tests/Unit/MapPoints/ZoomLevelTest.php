<?php

declare(strict_types=1);

namespace Tests\Unit\MapPoints;

use App\MapPoints\ZoomLevel;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ZoomLevelTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{int<0, 22>, list<float|int>}>
     */
    public static function levels(): Iterator
    {
        yield 'zoom 0' => [0, [28.0, 28.0, 500.0, 500.0, 1]];
        yield 'zoom 1' => [1, [14.0, 14.0, 280.0, 280.0, 1]];
        yield 'zoom 2' => [2, [7.0, 7.0, 140.0, 140.0, 1]];
        yield 'zoom 3' => [3, [4.551054502918357, 7.910156249999998, 70.0, 70.0, 1]];
        yield 'zoom 4' => [4, [2.2612922318212054, 3.9550781249999996, 35.0, 35.0, 1]];
        yield 'zoom 5' => [5, [1.102497612310413, 1.9775390624999996, 15.0, 15.0, 1]];
        yield 'zoom 6' => [6, [0.5494040248974904, 0.9887695312499999, 9.0, 9.0, 1]];
        yield 'zoom 7' => [7, [0.2753512937269643, 0.49438476562499994, 4.0, 4.0, 1]];
        yield 'zoom 8' => [8, [0.13747484680357702, 0.24719238281249964, 2.0, 2.0, 1]];
        yield 'zoom 9' => [9, [0.06910236840244854, 0.12359619140624965, 1.0, 1.0, 1]];
        yield 'zoom 10' => [10, [0.038303378731818764, 0.06179809570312499, 1.0, 1.0, 1]];
        yield 'zoom 11' => [11, [0.019133370009954288, 0.030899047851562497, 1.0, 1.0, 1]];
        yield 'zoom 12' => [12, [0.009568142768317838, 0.015449523925781248, 1.0, 1.0, 2]];
        yield 'zoom 13' => [13, [0.004780824461410893, 0.007724761962890624, 1.0, 1.0, 2]];
        yield 'zoom 14' => [14, [0.0023907989082000325, 0.003862380981445312, 1.0, 1.0, 2]];
        yield 'zoom 15' => [15, [0.0011953414289374833, 0.001931190490722656, 1.0, 1.0, 2]];
        yield 'zoom 16' => [16, [0.000597647419671774, 0.000965595245361328, 1.0, 1.0, 3]];
        yield 'zoom 17' => [17, [0.00029882364375244787, 0.000482797622680664, 1.0, 1.0, 3]];
        yield 'zoom 18' => [18, [0.00014941180529755226, 0.000241398811340332, 1.0, 1.0, 3]];
        yield 'zoom 19' => [19, [7.470591500784678e-5, 0.000120699405670166, 1.0, 1.0, 3]];
        yield 'zoom 20' => [20, [3.735299630237324e-5, 6.0349702835083e-5, 1.0, 1.0, 4]];
        yield 'zoom 21' => [21, [1.871963533769374e-5, 3.01748514175415e-5, 1.0, 1.0, 4]];
        yield 'zoom 22' => [22, [9.359818806629366e-6, 1.508742570877075e-5, 1.0, 1.0, 4]];
    }

    /**
     * The cache files are made elsewhere, in chunks of these sizes.
     *
     * @param int<0, 22> $zoom
     * @param list<float|int> $sizes
     */
    #[DataProvider('levels')]
    public function test_each_zoom_has_its_cluster_limits_and_chunk_sizes(int $zoom, array $sizes): void
    {
        $zoomLevel = ZoomLevel::at($zoom);

        $this->assertSame(
            $sizes,
            [
                $zoomLevel->latClusterLimit,
                $zoomLevel->lngClusterLimit,
                $zoomLevel->latChunkSize,
                $zoomLevel->lngChunkSize,
                $zoomLevel->chunkDecimals,
            ],
        );
    }
}
