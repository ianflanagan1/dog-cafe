<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Support;

use App\Framework\Support\Url;
use InvalidArgumentException;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UrlTest extends TestCase
{
    #[DataProvider('webAddresses')]
    public function test_a_web_address_is_kept_as_it_was_written(string $address): void
    {
        $this->assertSame($address, Url::from($address)->address);
        $this->assertSame($address, Url::webAddress($address)?->address);
        $this->assertNotInstanceOf(Url::class, Url::localPath($address));
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function webAddresses(): Iterator
    {
        yield 'https' => ['https://dog.example/?a=1&b=2'];
        yield 'http' => ['http://dog.example'];
        yield 'upper case' => ['HTTPS://DOG.EXAMPLE'];
    }

    #[DataProvider('localPaths')]
    public function test_a_path_on_this_site_is_an_address_but_not_a_web_address(string $path): void
    {
        $this->assertSame($path, Url::from($path)->address);
        $this->assertSame($path, Url::localPath($path)?->address);
        $this->assertNotInstanceOf(Url::class, Url::webAddress($path));
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function localPaths(): Iterator
    {
        yield 'home' => ['/'];
        yield 'with a query' => ['/list?page=2'];
        yield 'with an address in its query' => ['/login?location=https://dog.example'];
        yield 'with escaped characters' => ['/venue/caf%C3%A9%0A'];
    }

    #[DataProvider('pathsWithAControlCharacter')]
    public function test_a_path_from_outside_holds_no_control_character(string $text): void
    {
        $this->assertNotInstanceOf(Url::class, Url::localPath($text));
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function pathsWithAControlCharacter(): Iterator
    {
        yield 'a tab' => ["/list\t/dog"];
        yield 'a line break' => ["/list\r\nSet-Cookie: a=b"];
        yield 'a line break at the end' => ["/list\n"];
        yield 'a null byte' => ["/list\0"];
        yield 'a delete' => ["/list\x7F"];
    }

    #[DataProvider('otherText')]
    public function test_anything_else_is_refused(string $text): void
    {
        $this->assertNotInstanceOf(Url::class, Url::webAddress($text));
        $this->assertNotInstanceOf(Url::class, Url::localPath($text));
        $this->expectException(InvalidArgumentException::class);

        Url::from($text);
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function otherText(): Iterator
    {
        yield 'nothing' => [''];
        yield 'a script' => ['javascript:alert(1)'];
        yield 'a script after a space' => [' javascript:alert(1)'];
        yield 'a script holding a web address' => ["javascript:alert(1)//\nhttps://dog.example"];
        yield 'embedded data' => ['data:text/html,x'];
        yield 'no scheme' => ['dog.example'];
        yield 'another site, without a scheme' => ['//dog.example'];
        yield 'another site, with a backslash' => ['/\dog.example'];
        yield 'another site, hidden by a tab' => ["/\t/dog.example"];
        yield 'a web address without a host' => ['https:///path'];
    }
}
