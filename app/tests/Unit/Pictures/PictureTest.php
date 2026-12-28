<?php

declare(strict_types=1);

namespace Tests\Unit\Pictures;

use App\Pictures\Picture;
use App\Pictures\PictureError;
use App\Pictures\PictureType;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PictureTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{string, PictureType}>
     */
    public static function pictures(): Iterator
    {
        yield 'JPEG' => ["\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00", PictureType::Jpeg];
        yield 'PNG' => ["\x89PNG\r\n\x1A\n\x00\x00\x00\x0DIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00", PictureType::Png];
        yield 'WebP' => ["RIFF\x1A\x00\x00\x00WEBPVP8L\x0D\x00\x00\x00\x2F\x00\x00\x00", PictureType::Webp];
        yield 'GIF' => ["GIF89a\x01\x00\x01\x00\x00\x00\x00;", PictureType::Gif];
    }

    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function otherBytes(): Iterator
    {
        yield 'nothing' => [''];
        yield 'a page' => ['<!DOCTYPE html><html></html>'];
        yield 'an SVG, which can hold a script' => ['<svg xmlns="http://www.w3.org/2000/svg"></svg>'];
        yield 'a program' => ['<?php echo 1;'];
    }

    #[DataProvider('pictures')]
    public function test_the_bytes_themselves_say_what_type_a_picture_is(string $bytes, PictureType $pictureType): void
    {
        $picture = Picture::fromBytes($bytes);

        $this->assertInstanceOf(Success::class, $picture);
        $this->assertSame($pictureType, $picture->value->pictureType);
        $this->assertSame($bytes, $picture->value->bytes);
    }

    #[DataProvider('otherBytes')]
    public function test_other_bytes_are_no_picture(string $bytes): void
    {
        $picture = Picture::fromBytes($bytes);

        $this->assertInstanceOf(Failure::class, $picture);
        $this->assertSame(PictureError::UnknownType, $picture->error);
    }
}
