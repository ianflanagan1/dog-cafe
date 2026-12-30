<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\AppUserPictureChange;
use App\Services\AppUserPictureService;
use IanFlanagan\PhpLog\FakeLog;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAppUsers;
use Tests\Fakes\FakePictureDownloads;
use Tests\Fixtures\TemporaryDirectory;

final class AppUserPictureServiceTest extends TestCase
{
    private const string URL = 'https://example.test/a.jpg';

    private const string SUFFIX = 'someone@example.test';

    private const string GIF = "GIF89a\x01\x00\x01\x00\x00\x00\x00;";

    private TemporaryDirectory $temporaryDirectory;

    private AppUserPictureService $appUserPictureService;

    #[Override]
    protected function setUp(): void
    {
        $this->temporaryDirectory = TemporaryDirectory::create();
        $this->appUserPictureService = new AppUserPictureService(
            appUsers: new FakeAppUsers(),
            filesystemOperator: new Filesystem(new LocalFilesystemAdapter($this->temporaryDirectory->path)),
            pictureDownloads: new FakePictureDownloads([
                self::URL => self::GIF,
                'https://example.test/page' => '<html></html>',
            ]),
            log: new FakeLog(),
        );
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->temporaryDirectory->delete();
    }

    public function test_a_user_without_a_picture_who_still_has_none_is_unchanged(): void
    {
        $this->assertSame(
            AppUserPictureChange::Unchanged,
            AppUserPictureService::change(
                existingFilename: null,
                newUrl: null,
                uniqueSuffix: self::SUFFIX,
            ),
        );
    }

    public function test_a_user_without_a_picture_who_now_has_one_gets_it(): void
    {
        $this->assertSame(
            AppUserPictureChange::Replace,
            AppUserPictureService::change(
                existingFilename: null,
                newUrl: self::URL,
                uniqueSuffix: self::SUFFIX,
            ),
        );
    }

    public function test_a_user_whose_provider_no_longer_has_a_picture_loses_theirs(): void
    {
        $this->assertSame(
            AppUserPictureChange::Remove,
            AppUserPictureService::change(
                existingFilename: 'abc.jpg',
                newUrl: null,
                uniqueSuffix: self::SUFFIX,
            ),
        );
    }

    public function test_a_user_whose_saved_picture_came_from_the_same_url_is_unchanged(): void
    {
        $saved = substr(
            string: hash(
                algo: 'sha256',
                data: self::URL . self::SUFFIX,
                binary: false,
            ),
            offset: 0,
            length: 40,
        ) . '.jpg';

        $this->assertSame(
            AppUserPictureChange::Unchanged,
            AppUserPictureService::change(
                existingFilename: $saved,
                newUrl: self::URL,
                uniqueSuffix: self::SUFFIX,
            ),
        );
    }

    public function test_a_user_whose_provider_has_a_different_picture_gets_the_new_one(): void
    {
        $this->assertSame(
            AppUserPictureChange::Replace,
            AppUserPictureService::change(
                existingFilename: 'abc.jpg',
                newUrl: self::URL,
                uniqueSuffix: self::SUFFIX,
            ),
        );
    }

    public function test_a_saved_picture_is_in_the_user_folder_of_media_with_the_extension_of_its_type(): void
    {
        $filename = $this->appUserPictureService->save(self::URL, self::SUFFIX);

        $this->assertNotNull($filename);
        $this->assertStringEndsWith('.gif', $filename);
        $this->assertSame(self::GIF, $this->temporaryDirectory->read('user/' . $filename));
    }

    public function test_a_saved_picture_is_recognised_as_the_one_from_its_url(): void
    {
        $this->assertSame(
            AppUserPictureChange::Unchanged,
            AppUserPictureService::change(
                existingFilename: $this->appUserPictureService->save(self::URL, self::SUFFIX),
                newUrl: self::URL,
                uniqueSuffix: self::SUFFIX,
            ),
        );
    }

    public function test_nothing_is_saved_from_a_url_without_a_picture(): void
    {
        $this->assertNull($this->appUserPictureService->save('https://example.test/page', self::SUFFIX));
        $this->assertNull($this->appUserPictureService->save('https://example.test/missing', self::SUFFIX));
        $this->assertDirectoryDoesNotExist($this->temporaryDirectory->path . '/user');
    }

    public function test_a_deleted_picture_is_removed_from_media(): void
    {
        $this->temporaryDirectory->write('user/abc.jpg', 'image bytes');

        $this->appUserPictureService->delete('abc.jpg');

        $this->assertNull($this->temporaryDirectory->read('user/abc.jpg'));
    }
}
