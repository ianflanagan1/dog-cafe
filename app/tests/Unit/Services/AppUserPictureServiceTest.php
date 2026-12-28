<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Framework\Database\GenericRepository;
use App\Framework\HttpClient\HttpClientInterface;
use App\Framework\Support\File;
use App\Framework\Support\Image;
use App\Framework\Support\StringGenerator;
use App\Repositories\AppUserRepository;
use App\Services\AppUserPictureChange;
use App\Services\AppUserPictureService;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\UnconnectedDatabase;

final class AppUserPictureServiceTest extends TestCase
{
    private const string URL = 'https://example.test/a.jpg';

    private const string SUFFIX = 'someone@example.test';

    private Filesystem $filesystem;

    private AppUserPictureService $appUserPictureService;

    #[Override]
    protected function setUp(): void
    {
        $mediaRoot = sys_get_temp_dir() . '/app-user-picture-test-' . StringGenerator::hex(bytes: 8);
        $this->filesystem = new Filesystem(new LocalFilesystemAdapter($mediaRoot));
        $file = new File(self::createStub(HttpClientInterface::class));
        $database = UnconnectedDatabase::create();
        $this->appUserPictureService = new AppUserPictureService(
            new AppUserRepository($database, new GenericRepository($database)),
            $this->filesystem,
            new Image($file),
            $file,
        );
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->filesystem->deleteDirectory(location: '');
    }

    public function test_a_user_without_a_picture_who_still_has_none_is_unchanged(): void
    {
        $this->assertSame(
            AppUserPictureChange::Unchanged,
            AppUserPictureService::change(existingFilename: null, newUrl: null, uniqueSuffix: self::SUFFIX),
        );
    }

    public function test_a_user_without_a_picture_who_now_has_one_gets_it(): void
    {
        $this->assertSame(
            AppUserPictureChange::Replace,
            AppUserPictureService::change(existingFilename: null, newUrl: self::URL, uniqueSuffix: self::SUFFIX),
        );
    }

    public function test_a_user_whose_provider_no_longer_has_a_picture_loses_theirs(): void
    {
        $this->assertSame(
            AppUserPictureChange::Remove,
            AppUserPictureService::change(existingFilename: 'abc.jpg', newUrl: null, uniqueSuffix: self::SUFFIX),
        );
    }

    public function test_a_user_whose_saved_picture_came_from_the_same_url_is_unchanged(): void
    {
        $saved = sha1(self::URL . self::SUFFIX) . '.jpg'; // @phpstan-ignore disallowed.function (mirrors the filename the service derives)

        $this->assertSame(
            AppUserPictureChange::Unchanged,
            AppUserPictureService::change($saved, self::URL, self::SUFFIX),
        );
    }

    public function test_a_user_whose_provider_has_a_different_picture_gets_the_new_one(): void
    {
        $this->assertSame(
            AppUserPictureChange::Replace,
            AppUserPictureService::change('abc.jpg', self::URL, self::SUFFIX),
        );
    }

    public function test_a_stored_picture_is_moved_into_the_user_folder_of_media(): void
    {
        $file = sys_get_temp_dir() . '/app-user-picture-test-' . StringGenerator::hex(bytes: 8);
        file_put_contents($file, 'image bytes');

        $this->assertTrue($this->appUserPictureService->store($file, 'abc.jpg'));

        $this->assertSame('image bytes', $this->filesystem->read('user/abc.jpg'));
        $this->assertFileDoesNotExist($file);
    }

    public function test_a_deleted_picture_is_removed_from_media(): void
    {
        $this->filesystem->write('user/abc.jpg', 'image bytes');

        $this->appUserPictureService->delete('abc.jpg');

        $this->assertFalse($this->filesystem->fileExists('user/abc.jpg'));
    }
}
