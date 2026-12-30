<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\AppUserPictureChange;
use App\Services\AppUserPictureService;
use App\Users\NoPicture;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpValueCollections\ImmutableList;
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

    private FakeAppUsers $fakeAppUsers;

    private FakeLog $fakeLog;

    private AppUserPictureService $appUserPictureService;

    #[Override]
    protected function setUp(): void
    {
        $this->temporaryDirectory = TemporaryDirectory::create();
        $this->fakeAppUsers = new FakeAppUsers();
        $this->fakeLog = new FakeLog();
        $this->appUserPictureService = new AppUserPictureService(
            appUsers: $this->fakeAppUsers,
            filesystemOperator: new Filesystem(new LocalFilesystemAdapter($this->temporaryDirectory->path)),
            pictureDownloads: new FakePictureDownloads([
                self::URL => self::GIF,
                'https://example.test/page' => '<html></html>',
            ]),
            log: $this->fakeLog,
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
        $this->assertSame(
            AppUserPictureChange::Unchanged,
            AppUserPictureService::change(
                existingFilename: self::savedName(),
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

        $this->assertSame(self::savedName(), $filename);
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
        $this->assertSame([], $this->fakeLog->events);
    }

    public function test_a_picture_that_cannot_be_stored_is_logged_and_not_saved(): void
    {
        $this->temporaryDirectory->write('user', 'a file where the folder should be');

        $this->assertNull($this->appUserPictureService->save(self::URL, self::SUFFIX));
        $this->assertSame(["Can't store a picture"], $this->loggedMessages());
    }

    public function test_a_picture_that_cannot_be_deleted_is_logged(): void
    {
        $this->temporaryDirectory->write('user/abc.jpg/file', 'a folder where the picture should be');

        $this->appUserPictureService->delete('abc.jpg');

        $this->assertSame(["Can't delete a picture"], $this->loggedMessages());
    }

    public function test_a_new_picture_takes_the_place_of_the_users_old_one(): void
    {
        $id = $this->userWithPicture('abc.jpg');

        $filename = $this->appUserPictureService->updateIfChanged(
            appUserId: $id,
            existingFilename: 'abc.jpg',
            newUrl: self::URL,
            uniqueSuffix: self::SUFFIX,
        );

        $this->assertSame(self::savedName(), $filename);
        $this->assertSame(self::savedName(), $this->fakeAppUsers->findById($id)?->picture);
        $this->assertSame(self::GIF, $this->temporaryDirectory->read('user/' . self::savedName()));
        $this->assertNull($this->temporaryDirectory->read('user/abc.jpg'));
    }

    public function test_a_first_picture_is_saved_with_none_to_delete(): void
    {
        $id = $this->fakeAppUsers->add(
            email: self::SUFFIX,
            name: null,
            picture: null,
        );

        $filename = $this->appUserPictureService->updateIfChanged(
            appUserId: $id,
            existingFilename: null,
            newUrl: self::URL,
            uniqueSuffix: self::SUFFIX,
        );

        $this->assertSame(self::savedName(), $filename);
        $this->assertSame(self::savedName(), $this->fakeAppUsers->findById($id)?->picture);
        $this->assertSame([], $this->fakeLog->events);
    }

    public function test_a_picture_that_the_provider_no_longer_has_is_forgotten_and_deleted(): void
    {
        $id = $this->userWithPicture('abc.jpg');

        $this->assertNull($this->appUserPictureService->updateIfChanged(
            appUserId: $id,
            existingFilename: 'abc.jpg',
            newUrl: null,
            uniqueSuffix: self::SUFFIX,
        ));
        $this->assertSame(NoPicture::Saved, $this->fakeAppUsers->findById($id)?->picture);
        $this->assertNull($this->temporaryDirectory->read('user/abc.jpg'));
    }

    public function test_an_unchanged_picture_is_left_alone(): void
    {
        $id = $this->userWithPicture(self::savedName());

        $filename = $this->appUserPictureService->updateIfChanged(
            appUserId: $id,
            existingFilename: self::savedName(),
            newUrl: self::URL,
            uniqueSuffix: self::SUFFIX,
        );

        $this->assertSame(self::savedName(), $filename);
        $this->assertSame('image bytes', $this->temporaryDirectory->read('user/' . self::savedName()));
    }

    /**
     * The name that the picture at URL is saved under, within the 45 characters that the database has room for.
     *
     * @return non-empty-string
     */
    private static function savedName(): string
    {
        return substr(
            string: hash(
                algo: 'sha256',
                data: self::URL . self::SUFFIX,
                binary: false,
            ),
            offset: 0,
            length: 40,
        ) . '.gif';
    }

    /**
     * @param non-empty-string $filename
     * @return int<1, max> The user's ID
     */
    private function userWithPicture(string $filename): int
    {
        $this->temporaryDirectory->write('user/' . $filename, 'image bytes');

        return $this->fakeAppUsers->add(
            email: self::SUFFIX,
            name: null,
            picture: $filename,
        );
    }

    /**
     * @return list<string>
     */
    private function loggedMessages(): array
    {
        return ImmutableList::fromArray($this->fakeLog->events)
            ->map(static fn (LogEvent $logEvent): string => $logEvent->message)
            ->items;
    }
}
