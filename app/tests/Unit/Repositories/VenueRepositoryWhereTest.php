<?php

declare(strict_types=1);

namespace Tests\Unit\Repositories;

use App\Enums\Locality;
use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\OpeningHours\LocalTime;
use App\Repositories\VenueRepository;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\Instants;

final class VenueRepositoryWhereTest extends TestCase
{
    public function test_a_map_search_is_within_its_rectangle_whichever_corners_it_names(): void
    {
        $where = VenueRepository::getWhereForMap(
            lat1: 52.0,
            lat2: 51.0,
            lng1: 0.5,
            lng2: -0.5,
            types: [],
            openingFilter: OpeningFilter::AnyTime,
            localTime: self::fridayAfternoon(),
        );

        $this->assertSame('WHERE active = true AND lat BETWEEN ? AND ? AND lng BETWEEN ? AND ?', $where->toSql());
        $this->assertSame(
            [51.0, 52.0, -0.5, 0.5],
            $where->parameters,
        );
    }

    public function test_a_list_is_of_one_town(): void
    {
        $where = VenueRepository::getWhereForList(
            townId: 7,
            types: [],
            openingFilter: OpeningFilter::AnyTime,
            localTime: self::fridayAfternoon(),
        );

        $this->assertSame('WHERE active = true AND town_id = 7', $where->toSql());
    }

    public function test_a_venue_of_any_of_the_types_is_listed(): void
    {
        $where = VenueRepository::getWhereForList(
            townId: null,
            types: [VenueType::Cafe, VenueType::Bar],
            openingFilter: OpeningFilter::AnyTime,
            localTime: self::fridayAfternoon(),
        );

        $this->assertSame('WHERE active = true AND (is_cafe = true OR is_bar = true)', $where->toSql());
    }

    public function test_every_type_is_the_same_as_no_type(): void
    {
        $where = VenueRepository::getWhereForList(
            townId: null,
            types: VenueType::cases(),
            openingFilter: OpeningFilter::AnyTime,
            localTime: self::fridayAfternoon(),
        );

        $this->assertSame('WHERE active = true', $where->toSql());
    }

    public function test_an_open_venue_is_open_at_the_time_given(): void
    {
        $where = VenueRepository::getWhereForList(
            townId: null,
            types: [],
            openingFilter: OpeningFilter::OpenNow,
            localTime: self::fridayAfternoon(),
        );

        $this->assertSame('WHERE active = true AND CAST(? AS TIME) BETWEEN open_5 AND close_5', $where->toSql());
        $this->assertSame(['14:30:15'], $where->parameters);
    }

    public function test_favourites_are_listed_even_once_closed_for_good(): void
    {
        $where = VenueRepository::getWhereForFavs(
            favourites: [3, 5],
            townId: null,
            types: [],
            openingFilter: OpeningFilter::AnyTime,
            localTime: self::fridayAfternoon(),
        );

        $this->assertSame('WHERE (id = 3 OR id = 5)', $where->toSql());
    }

    private static function fridayAfternoon(): LocalTime
    {
        return LocalTime::at(Instants::utc('2026-01-09 14:30:15'), Locality::UnitedKingdom);
    }
}
