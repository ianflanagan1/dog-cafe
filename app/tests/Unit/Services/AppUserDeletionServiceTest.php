<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Framework\Session\Auth;
use App\Services\AppUserDeletionService;
use App\Services\AppUserPictureService;
use App\Users\AppUser;
use App\Users\AppUsers;
use IanFlanagan\PhpLog\FakeLog;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Browser;
use Tests\Fakes\FakeAppUsers;
use Tests\Fakes\FakePictureDownloads;
use Tests\Fixtures\TemporaryDirectory;

final class AppUserDeletionServiceTest extends TestCase
{
    private TemporaryDirectory $temporaryDirectory;

    private Browser $browser;

    private FakeAppUsers $fakeAppUsers;

    private FakeLog $fakeLog;

    #[Override]
    protected function setUp(): void
    {
        $this->temporaryDirectory = TemporaryDirectory::create();
        $this->browser = Browser::withoutCookies();
        $this->fakeAppUsers = new FakeAppUsers();
        $this->fakeLog = new FakeLog();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->temporaryDirectory->delete();
    }

    public function test_the_user_who_is_logged_in_is_forgotten_with_their_picture(): void
    {
        $this->temporaryDirectory->write('user/me.jpg', 'image bytes');
        $id = $this->logInAsNewUser('me.jpg');

        $this->assertTrue($this->appUserDeletionService($this->fakeAppUsers)->handle());
        $this->assertNotInstanceOf(AppUser::class, $this->fakeAppUsers->findById($id));
        $this->assertNull($this->temporaryDirectory->read('user/me.jpg'));
        $this->assertSame([], $this->fakeLog->events);
    }

    public function test_a_user_without_a_picture_is_forgotten(): void
    {
        $id = $this->logInAsNewUser(null);

        $this->assertTrue($this->appUserDeletionService($this->fakeAppUsers)->handle());
        $this->assertNotInstanceOf(AppUser::class, $this->fakeAppUsers->findById($id));
        $this->assertSame([], $this->fakeLog->events);
    }

    public function test_when_nobody_is_logged_in_nobody_is_forgotten(): void
    {
        $this->assertFalse($this->appUserDeletionService($this->fakeAppUsers)->handle());
        $this->assertLogged(message: 'Nobody is logged in to delete', fields: []);
    }

    public function test_a_user_who_is_already_forgotten_cannot_be_again(): void
    {
        $id = $this->logInAsNewUser(null);
        $this->assertTrue($this->fakeAppUsers->anonymise($id));

        $this->assertFalse($this->appUserDeletionService($this->fakeAppUsers)->handle());
        $this->assertLogged('The user to delete does not exist', ['user' => $id]);
    }

    public function test_a_user_whom_the_database_did_not_change_is_not_reported_as_forgotten(): void
    {
        $id = $this->logInAsNewUser(null);

        $this->assertFalse($this->appUserDeletionService(new UnchangingAppUsers($this->fakeAppUsers))->handle());
        $this->assertLogged('The user to delete was not anonymised', ['user' => $id]);
    }

    /**
     * @param ?non-empty-string $picture
     * @return int<1, max>
     */
    private function logInAsNewUser(?string $picture): int
    {
        $id = $this->fakeAppUsers->add(
            email: 'me@example.test',
            name: null,
            picture: $picture,
        );
        $this->browser->receive(new Auth($this->browser->request())->login($id, $picture));

        return $id;
    }

    private function appUserDeletionService(AppUsers $appUsers): AppUserDeletionService
    {
        return new AppUserDeletionService(
            auth: new Auth($this->browser->request()),
            appUsers: $appUsers,
            appUserPictureService: new AppUserPictureService(
                appUsers: $appUsers,
                filesystemOperator: new Filesystem(new LocalFilesystemAdapter($this->temporaryDirectory->path)),
                pictureDownloads: new FakePictureDownloads([]),
                log: $this->fakeLog,
            ),
            log: $this->fakeLog,
        );
    }

    /**
     * @param literal-string $message
     * @param array<literal-string, int> $fields
     */
    private function assertLogged(string $message, array $fields): void
    {
        EqualityAssertion::assertEqual(
            expected: [LogEvent::of(
                level: LogLevel::Error,
                message: $message,
                fields: $fields,
            )],
            actual: $this->fakeLog->events,
        );
    }
}

/**
 * Users of a database that forgets nobody, as when another request deletes the user first.
 */
final readonly class UnchangingAppUsers implements AppUsers
{
    public function __construct(private FakeAppUsers $fakeAppUsers)
    {
    }

    #[Override]
    public function add(string $email, ?string $name, ?string $picture): int
    {
        return $this->fakeAppUsers->add(
            email: $email,
            name: $name,
            picture: $picture,
        );
    }

    #[Override]
    public function findById(int $id): ?AppUser
    {
        return $this->fakeAppUsers->findById($id);
    }

    #[Override]
    public function findByEmail(string $email): ?AppUser
    {
        return $this->fakeAppUsers->findByEmail($email);
    }

    #[Override]
    public function updatePicture(int $id, ?string $picture): void
    {
        $this->fakeAppUsers->updatePicture($id, $picture);
    }

    #[Override]
    public function anonymise(int $id): bool
    {
        return false;
    }
}
