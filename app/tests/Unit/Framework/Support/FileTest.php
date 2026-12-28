<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Support;

use App\Framework\HttpClient\HttpClientInterface;
use App\Framework\Support\File;
use App\Framework\Support\StringGenerator;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FileTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{non-empty-string}>
     */
    public static function urls_that_are_not_http(): Iterator
    {
        yield 'Local file' => ['file:///etc/passwd'];
        yield 'FTP' => ['ftp://example.com/image.jpg'];
        yield 'Gopher' => ['gopher://example.com/'];
        yield 'No scheme' => ['example.com/image.jpg'];
        yield 'Not a URL' => ['not a url'];
        yield 'HTTP without host' => ['http:///image.jpg'];
    }

    /**
     * @param non-empty-string $url
     */
    #[DataProvider('urls_that_are_not_http')]
    public function test_download_refuses_a_url_that_is_not_http_or_https(string $url): void
    {
        $target = sys_get_temp_dir() . '/file-test-' . StringGenerator::hex(bytes: 8);

        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient->expects($this->never())->method('download');

        $this->assertFalse(new File($httpClient)->download(
            url: $url,
            file: $target,
            filePermissions: 0600,
            mkdirPermissions: 0700,
        ));
        $this->assertFileDoesNotExist($target);
        $this->assertFileDoesNotExist($target . '.part');
    }
}
