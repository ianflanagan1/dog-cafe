<?php

declare(strict_types=1);

namespace App\MapPoints;

use App\Framework\Support\StandardTypes;
use IanFlanagan\PhpResultType\Value;

/**
 * How the map's points are put together at one level of zoom, each size in degrees.
 *
 * The distance between two points is expensive to calculate, so only points within the cluster limits of each other are
 * compared.
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type MapZoom from StandardTypes
 */
final readonly class ZoomLevel implements Value
{
    /**
     * @param PosInt $chunkDecimals How many decimals a chunk's file name gives its coordinates with
     */
    private function __construct(
        public float $latClusterLimit,
        public float $lngClusterLimit,
        public float $latChunkSize,
        public float $lngChunkSize,
        public int $chunkDecimals,
    ) {
    }

    /**
     * @param MapZoom $zoom
     */
    public static function at(int $zoom): self
    {
        return match ($zoom) {
            0 => self::of(
                latClusterLimit: 28.0,
                lngClusterLimit: 28.0,
                latChunkSize: 500.0,
                lngChunkSize: 500.0,
                chunkDecimals: 1,
            ),
            1 => self::of(
                latClusterLimit: 14.0,
                lngClusterLimit: 14.0,
                latChunkSize: 280.0,
                lngChunkSize: 280.0,
                chunkDecimals: 1,
            ),
            2 => self::of(
                latClusterLimit: 7.0,
                lngClusterLimit: 7.0,
                latChunkSize: 140.0,
                lngChunkSize: 140.0,
                chunkDecimals: 1,
            ),
            3 => self::of(
                latClusterLimit: 4.551054502918357,
                lngClusterLimit: 7.910156249999998,
                latChunkSize: 70.0,
                lngChunkSize: 70.0,
                chunkDecimals: 1,
            ),
            4 => self::of(
                latClusterLimit: 2.2612922318212054,
                lngClusterLimit: 3.9550781249999996,
                latChunkSize: 35.0,
                lngChunkSize: 35.0,
                chunkDecimals: 1,
            ),
            5 => self::of(
                latClusterLimit: 1.102497612310413,
                lngClusterLimit: 1.9775390624999996,
                latChunkSize: 15.0,
                lngChunkSize: 15.0,
                chunkDecimals: 1,
            ),
            6 => self::of(
                latClusterLimit: 0.5494040248974904,
                lngClusterLimit: 0.9887695312499999,
                latChunkSize: 9.0,
                lngChunkSize: 9.0,
                chunkDecimals: 1,
            ),
            7 => self::of(
                latClusterLimit: 0.2753512937269643,
                lngClusterLimit: 0.49438476562499994,
                latChunkSize: 4.0,
                lngChunkSize: 4.0,
                chunkDecimals: 1,
            ),
            8 => self::of(
                latClusterLimit: 0.13747484680357702,
                lngClusterLimit: 0.24719238281249964,
                latChunkSize: 2.0,
                lngChunkSize: 2.0,
                chunkDecimals: 1,
            ),
            9 => self::of(
                latClusterLimit: 0.06910236840244854,
                lngClusterLimit: 0.12359619140624965,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 1,
            ),
            10 => self::of(
                latClusterLimit: 0.038303378731818764,
                lngClusterLimit: 0.06179809570312499,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 1,
            ),
            11 => self::of(
                latClusterLimit: 0.019133370009954288,
                lngClusterLimit: 0.030899047851562497,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 1,
            ),
            12 => self::of(
                latClusterLimit: 0.009568142768317838,
                lngClusterLimit: 0.015449523925781248,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 2,
            ),
            13 => self::of(
                latClusterLimit: 0.004780824461410893,
                lngClusterLimit: 0.007724761962890624,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 2,
            ),
            14 => self::of(
                latClusterLimit: 0.0023907989082000325,
                lngClusterLimit: 0.003862380981445312,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 2,
            ),
            15 => self::of(
                latClusterLimit: 0.0011953414289374833,
                lngClusterLimit: 0.001931190490722656,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 2,
            ),
            16 => self::of(
                latClusterLimit: 0.000597647419671774,
                lngClusterLimit: 0.000965595245361328,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 3,
            ),
            17 => self::of(
                latClusterLimit: 0.00029882364375244787,
                lngClusterLimit: 0.000482797622680664,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 3,
            ),
            18 => self::of(
                latClusterLimit: 0.00014941180529755226,
                lngClusterLimit: 0.000241398811340332,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 3,
            ),
            19 => self::of(
                latClusterLimit: 7.470591500784678e-5,
                lngClusterLimit: 0.000120699405670166,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 3,
            ),
            20 => self::of(
                latClusterLimit: 3.735299630237324e-5,
                lngClusterLimit: 6.0349702835083e-5,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 4,
            ),
            21 => self::of(
                latClusterLimit: 1.871963533769374e-5,
                lngClusterLimit: 3.01748514175415e-5,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 4,
            ),
            22 => self::of(
                latClusterLimit: 9.359818806629366e-6,
                lngClusterLimit: 1.508742570877075e-5,
                latChunkSize: 1.0,
                lngChunkSize: 1.0,
                chunkDecimals: 4,
            ),
        };
    }

    /**
     * @param PosInt $chunkDecimals
     */
    private static function of(float $latClusterLimit, float $lngClusterLimit, float $latChunkSize, float $lngChunkSize, int $chunkDecimals): self
    {
        return new self(
            latClusterLimit: $latClusterLimit,
            lngClusterLimit: $lngClusterLimit,
            latChunkSize: $latChunkSize,
            lngChunkSize: $lngChunkSize,
            chunkDecimals: $chunkDecimals,
        );
    }
}
