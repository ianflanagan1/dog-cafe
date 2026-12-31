<?php

declare(strict_types=1);

namespace Tests\Integration\Favourites;

use App\Favourites\Favourites;
use App\Favourites\SqlFavourites;
use Closure;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeFavourites;
use Tests\Integration\TestDatabase;

/**
 * What every Favourites promises.
 */
#[Group('integration')]
final class FavouritesTest extends TestCase
{
    private const string EXT_ID = 'eef4d94e4a779554c6a3b9';

    /**
     * @return Iterator<non-empty-string, array{Closure(): Favourites}>
     */
    public static function implementations(): Iterator
    {
        yield 'SQL' => [static fn (): Favourites => new SqlFavourites(TestDatabase::withEmptyTables())];
        yield 'fake' => [static fn (): Favourites => new FakeFavourites()];
    }

    /**
     * @param Closure(): Favourites $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_users_favourites_are_theirs_alone_in_the_order_they_were_saved(Closure $implementation): void
    {
        $favourites = $implementation();
        $favourites->add(
            appUserId: 1,
            venueId: 9,
            venueExtId: self::EXT_ID,
        );
        $favourites->add(
            appUserId: 2,
            venueId: 5,
            venueExtId: self::EXT_ID,
        );
        $favourites->add(
            appUserId: 1,
            venueId: 3,
            venueExtId: self::EXT_ID,
        );

        $this->assertSame(
            [9, 3],
            $favourites->venueIdsOf(1)->items,
        );
        $this->assertSame([], $favourites->venueIdsOf(3)->items);
    }

    /**
     * @param Closure(): Favourites $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_venue_is_removed_only_from_its_users_favourites(Closure $implementation): void
    {
        $favourites = $implementation();
        $favourites->add(
            appUserId: 1,
            venueId: 9,
            venueExtId: self::EXT_ID,
        );

        $favourites->remove(appUserId: 2, venueId: 9);
        $favourites->remove(appUserId: 1, venueId: 8);
        $this->assertSame([9], $favourites->venueIdsOf(1)->items);

        $favourites->remove(appUserId: 1, venueId: 9);
        $favourites->remove(appUserId: 1, venueId: 9);
        $this->assertSame([], $favourites->venueIdsOf(1)->items);
    }

    /**
     * @param Closure(): Favourites $implementation
     */
    #[DataProvider('implementations')]
    public function test_a_removed_venue_is_no_longer_a_favourite_until_it_is_saved_again(Closure $implementation): void
    {
        $favourites = $implementation();
        $favourites->add(
            appUserId: 1,
            venueId: 9,
            venueExtId: self::EXT_ID,
        );
        $favourites->add(
            appUserId: 1,
            venueId: 3,
            venueExtId: self::EXT_ID,
        );

        $favourites->remove(appUserId: 1, venueId: 9);
        $this->assertSame([3], $favourites->venueIdsOf(1)->items);

        $favourites->add(
            appUserId: 1,
            venueId: 9,
            venueExtId: self::EXT_ID,
        );
        $this->assertSame(
            [3, 9],
            $favourites->venueIdsOf(1)->items,
        );
    }
}
