<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Media;

use App\Framework\Media\MediaUrl;
use PHPUnit\Framework\TestCase;

final class MediaUrlTest extends TestCase
{
    public function test_a_path_is_joined_to_a_relative_base_url(): void
    {
        $this->assertSame('/media/user/a.jpg', new MediaUrl('/media')->of('user/a.jpg')->address);
    }

    public function test_a_path_is_joined_to_an_absolute_base_url(): void
    {
        $this->assertSame(
            'https://bucket.example.test/user/a.jpg',
            new MediaUrl('https://bucket.example.test')->of('user/a.jpg')->address,
        );
    }

    public function test_each_path_segment_is_url_encoded_but_the_slashes_between_them_are_kept(): void
    {
        $this->assertSame('/media/user%20pics/a%23b.jpg', new MediaUrl('/media')->of('user pics/a#b.jpg')->address);
    }
}
