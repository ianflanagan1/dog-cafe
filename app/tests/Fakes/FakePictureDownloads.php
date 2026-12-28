<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Pictures\Picture;
use App\Pictures\PictureDownloads;
use App\Pictures\PictureError;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Override;

/**
 * PictureDownloads of a web that holds the given bytes at the given addresses, and nothing else
 */
final readonly class FakePictureDownloads implements PictureDownloads
{
    /**
     * @param array<string, string> $bytesByUrl
     */
    public function __construct(private array $bytesByUrl)
    {
    }

    #[Override]
    public function download(string $url): Success|Failure
    {
        return isset($this->bytesByUrl[$url])
            ? Picture::fromBytes($this->bytesByUrl[$url])
            : Failure::of(PictureError::NoAnswer);
    }
}
