<?php

declare(strict_types=1);

namespace Tests\Integration\Users;

use App\Users\AppUser;
use App\Users\AppUsers;
use App\Users\NoPicture;
use App\Users\SqlAppUsers;
use Closure;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\FakeAppUsers;
use Tests\Integration\TestDatabase;

/**
 * What every AppUsers promises.
 */
#[Group('integration')]
final class AppUsersTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{Closure(): AppUsers}>
     */
    public static function implementations(): Iterator
    {
        yield 'SQL' => [static fn (): AppUsers => new SqlAppUsers(TestDatabase::withEmptyTables())];
        yield 'fake' => [static fn (): AppUsers => new FakeAppUsers()];
    }

    /**
     * @param Closure(): AppUsers $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_user_is_found_by_id_and_by_email(Closure $implementation): void
    {
        $appUsers = $implementation();
        $first = $appUsers->add(
            email: 'a@example.com',
            name: "O'Dog",
            picture: 'a.jpg',
        );
        $second = $appUsers->add(
            email: 'b@example.com',
            name: null,
            picture: null,
        );

        $this->assertUser(
            id: $first,
            picture: 'a.jpg',
            appUser: $appUsers->findById($first),
        );
        $this->assertUser(
            id: $first,
            picture: 'a.jpg',
            appUser: $appUsers->findByEmail('a@example.com'),
        );
        $this->assertUser(
            id: $second,
            picture: NoPicture::Saved,
            appUser: $appUsers->findByEmail('b@example.com'),
        );
    }

    /**
     * @param Closure(): AppUsers $implementation
     */
    #[DataProvider('implementations')]
    public function test_nobody_is_found_by_an_id_or_an_email_nobody_has(Closure $implementation): void
    {
        $appUsers = $implementation();

        $this->assertNotInstanceOf(AppUser::class, $appUsers->findById(1));
        $this->assertNotInstanceOf(AppUser::class, $appUsers->findByEmail('a@example.com'));
    }

    /**
     * @param Closure(): AppUsers $implementation
     */
    #[DataProvider('implementations')]
    public function test_an_email_address_has_one_user(Closure $implementation): void
    {
        $appUsers = $implementation();
        $this->assertSame(
            1,
            $appUsers->add(
                email: 'a@example.com',
                name: null,
                picture: null,
            ),
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('app_user_email_key');

        self::fail('It gave ' . $appUsers->add(
            email: 'a@example.com',
            name: null,
            picture: null,
        ));
    }

    /**
     * @param Closure(): AppUsers $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_users_picture_is_replaced_or_removed(Closure $implementation): void
    {
        $appUsers = $implementation();
        $id = $appUsers->add(
            email: 'a@example.com',
            name: null,
            picture: null,
        );

        $appUsers->updatePicture($id, 'new.jpg');
        $this->assertUser(
            id: $id,
            picture: 'new.jpg',
            appUser: $appUsers->findById($id),
        );

        $appUsers->updatePicture(id: $id, picture: null);
        $this->assertUser(
            id: $id,
            picture: NoPicture::Saved,
            appUser: $appUsers->findById($id),
        );
    }

    /**
     * @param Closure(): AppUsers $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_picture_for_nobody_is_refused(Closure $implementation): void
    {
        $appUsers = $implementation();

        $this->expectException(RuntimeException::class);

        $appUsers->updatePicture(id: 1, picture: 'me.jpg');
    }

    /**
     * @param Closure(): AppUsers $implementation
     */
    #[DataProvider('implementations')]
    public function test_an_anonymised_user_is_not_found_and_their_email_can_be_used_again(Closure $implementation): void
    {
        $appUsers = $implementation();
        $id = $appUsers->add(
            email: 'a@example.com',
            name: 'A',
            picture: 'a.jpg',
        );

        $this->assertTrue($appUsers->anonymise($id));
        $this->assertNotInstanceOf(AppUser::class, $appUsers->findById($id));
        $this->assertNotInstanceOf(AppUser::class, $appUsers->findByEmail('a@example.com'));
        $this->assertNotSame(
            $id,
            $appUsers->add(
                email: 'a@example.com',
                name: null,
                picture: null,
            ),
        );
    }

    /**
     * @param Closure(): AppUsers $implementation
     */
    #[DataProvider('implementations')]
    public function test_nobody_is_anonymised_by_an_id_nobody_has(Closure $implementation): void
    {
        $this->assertFalse($implementation()->anonymise(1));
    }

    private function assertUser(int $id, string|NoPicture $picture, ?AppUser $appUser): void
    {
        $this->assertInstanceOf(AppUser::class, $appUser);
        $this->assertSame($id, $appUser->id);
        $this->assertSame($picture, $appUser->picture);
    }
}
