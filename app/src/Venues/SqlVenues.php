<?php

declare(strict_types=1);

namespace App\Venues;

use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Framework\Database\Columns;
use App\OpeningHours\OpenBetween;
use App\OpeningHours\OpeningHours;
use IanFlanagan\PhpDatabase\PostgresDatabase;
use IanFlanagan\PhpDatabase\Row;
use IanFlanagan\PhpDatabase\Statement;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;
use RuntimeException;
use UnexpectedValueException;

final readonly class SqlVenues implements Venues
{
    private const int MAX_IMAGES = 7;

    private const string HOURS = 'open_0, close_0, open_1, close_1, open_2, close_2, open_3, close_3, open_4, close_4,
        open_5, close_5, open_6, close_6';

    private const string SUMMARY = 'ext_id, name, image, is_cafe, is_restaurant, is_bar, ' . self::HOURS;

    private const string DETAILS = 'id, ext_id, name, human_url, town, lat, lng, images, is_cafe, is_restaurant, is_bar,
        street, area, public_phone, website, ' . self::HOURS;

    public function __construct(private PostgresDatabase $postgresDatabase)
    {
    }

    #[Override]
    public function findDetailsByExtId(string $extId): ?VenueDetails
    {
        $rows = $this->rows('SELECT ' . self::DETAILS . ' FROM venue WHERE ext_id = :extId', ['extId' => $extId]);

        return $rows === [] ? null : self::details($rows[0]);
    }

    #[Override]
    public function findDetailsByHumanUrl(string $humanUrl): ?VenueDetails
    {
        $rows = $this->rows('SELECT ' . self::DETAILS . ' FROM venue WHERE human_url = :url', ['url' => $humanUrl]);

        return $rows === [] ? null : self::details($rows[0]);
    }

    #[Override]
    public function findSummary(string $extId): ?VenueSummary
    {
        $rows = $this->rows('SELECT ' . self::SUMMARY . ' FROM venue WHERE ext_id = :extId', ['extId' => $extId]);

        return $rows === [] ? null : self::summary($rows[0]);
    }

    #[Override]
    public function findId(string $extId): ?int
    {
        $rows = $this->rows('SELECT id FROM venue WHERE ext_id = :extId', ['extId' => $extId]);

        return $rows === [] ? null : Columns::id($rows[0], 'id');
    }

    #[Override]
    public function count(VenueSearch $venueSearch): int
    {
        $rows = $this->rows(
            sql: 'SELECT count(*) AS venues FROM venue WHERE ' . self::conditions($venueSearch),
            parameters: self::parameters($venueSearch),
        );

        return $rows === [] ? 0 : max(
            0,
            Columns::integer($rows[0], 'venues'),
        );
    }

    #[Override]
    public function page(VenueSearch $venueSearch, VenueOrderBy $venueOrderBy, int $page, int $pageSize): array
    {
        $order = match ($venueOrderBy) {
            // The nearest first needs a place to measure from, which no request gives yet
            VenueOrderBy::Smart, VenueOrderBy::NearTo => 'smart_sort',
        };

        return array_map(
            callback: self::summary(...),
            array: $this->rows(
                sql: 'SELECT ' . self::SUMMARY . ' FROM venue WHERE ' . self::conditions($venueSearch)
                    . " ORDER BY {$order} LIMIT :limit OFFSET :offset",
                parameters: [
                    ...self::parameters($venueSearch),
                    'limit'  => $pageSize,
                    'offset' => $pageSize * ($page - 1),
                ],
            ),
        );
    }

    #[Override]
    public function locations(VenueSearch $venueSearch): array
    {
        return array_map(
            callback: static fn (Row $row): VenueLocation => VenueLocation::of(
                extId: Columns::text($row, 'ext_id'),
                lat: Columns::float($row, 'lat'),
                lng: Columns::float($row, 'lng'),
            ),
            array: $this->rows(
                sql: 'SELECT ext_id, lat, lng FROM venue WHERE ' . self::conditions($venueSearch) . ' ORDER BY lat DESC',
                parameters: self::parameters($venueSearch),
            ),
        );
    }

    private static function conditions(VenueSearch $venueSearch): string
    {
        $area = $venueSearch->venueArea;
        $conditions = [match (true) {
            $area instanceof InTown      => 'active AND town_id = :town',
            $area instanceof InRectangle => 'active AND lat BETWEEN :latMin AND :latMax AND lng BETWEEN :lngMin AND :lngMax',
            // The IDs are integers, and a list has no parameter of its own
            $area instanceof Among       => $area->ids->isEmpty()
                ? 'false'
                : 'id IN (' . ImmutableList::join($area->ids->map(static fn (int $id): string => (string) $id), ', ') . ')',
        }];

        // Every type means any, which a venue without one has too
        if ($venueSearch->types !== [] && count($venueSearch->types) < count(VenueType::cases())) {
            $conditions[] = '(' . implode(
                separator: ' OR ',
                array: array_map(self::typeColumn(...), $venueSearch->types),
            ) . ')';
        }

        if ($venueSearch->openingFilter === OpeningFilter::OpenNow) {
            $day = $venueSearch->localTime->day;
            $yesterday = ($day + 6) % 7;
            // The same as Availability: a closing time no later than the opening one is on the day after
            $conditions[] = "(
                (open_{$day} <= CAST(:time AS TIME) AND (close_{$day} <= open_{$day} OR CAST(:time AS TIME) < close_{$day}))
                OR (close_{$yesterday} <= open_{$yesterday} AND CAST(:time AS TIME) < close_{$yesterday})
            )";
        }

        return implode(' AND ', $conditions);
    }

    /**
     * @return array<string, int|float|string>
     */
    private static function parameters(VenueSearch $venueSearch): array
    {
        $area = $venueSearch->venueArea;

        return [
            ...match (true) {
                $area instanceof InTown      => ['town' => $area->townId],
                $area instanceof InRectangle => [
                    'latMin' => $area->mapBounds->latMin,
                    'latMax' => $area->mapBounds->latMax,
                    'lngMin' => $area->mapBounds->lngMin,
                    'lngMax' => $area->mapBounds->lngMax,
                ],
                $area instanceof Among       => [],
            },
            ...$venueSearch->openingFilter === OpeningFilter::OpenNow ? ['time' => $venueSearch->localTime->time] : [],
        ];
    }

    private static function typeColumn(VenueType $venueType): string
    {
        return match ($venueType) {
            VenueType::Cafe       => 'is_cafe',
            VenueType::Restaurant => 'is_restaurant',
            VenueType::Bar        => 'is_bar',
        };
    }

    private static function summary(Row $row): VenueSummary
    {
        return VenueSummary::of(
            extId: Columns::text($row, 'ext_id'),
            name: Columns::text($row, 'name'),
            image: Columns::textOrNull($row, 'image') ?? NotRecorded::ForVenue,
            types: self::types($row),
            openingHours: self::openingHours($row),
        );
    }

    private static function details(Row $row): VenueDetails
    {
        return VenueDetails::of(
            id: Columns::id($row, 'id'),
            extId: Columns::text($row, 'ext_id'),
            name: Columns::text($row, 'name'),
            humanUrl: Columns::text($row, 'human_url'),
            town: Columns::text($row, 'town'),
            lat: Columns::float($row, 'lat'),
            lng: Columns::float($row, 'lng'),
            images: self::images($row),
            types: self::types($row),
            openingHours: self::openingHours($row),
            street: Columns::textOrNull($row, 'street') ?? NotRecorded::ForVenue,
            area: Columns::textOrNull($row, 'area') ?? NotRecorded::ForVenue,
            publicPhone: Columns::textOrNull($row, 'public_phone') ?? NotRecorded::ForVenue,
            website: Columns::textOrNull($row, 'website') ?? NotRecorded::ForVenue,
        );
    }

    /**
     * @return list<VenueType>
     */
    private static function types(Row $row): array
    {
        return array_values(array_filter(
            array: VenueType::cases(),
            callback: static fn (VenueType $venueType): bool => Columns::boolean($row, self::typeColumn($venueType)),
        ));
    }

    /**
     * A day with only one of its two times counts as closed.
     */
    private static function openingHours(Row $row): OpeningHours
    {
        $byDay = [];

        for ($day = 0; $day < 7; ++$day) {
            $opens = self::hoursAndMinutes($row, "open_{$day}");
            $closes = self::hoursAndMinutes($row, "close_{$day}");

            if ($opens !== null && $closes !== null) {
                $byDay[$day] = OpenBetween::of($opens, $closes);
            }
        }

        return OpeningHours::of($byDay);
    }

    /**
     * Postgres gives 09:05:00.
     *
     * @return ?non-empty-string
     */
    private static function hoursAndMinutes(Row $row, string $column): ?string
    {
        $time = substr(
            string: Columns::textOrNull($row, $column) ?? '',
            offset: 0,
            length: 5,
        );

        return $time === '' ? null : $time;
    }

    /**
     * The first of the filenames in the column's JSON.
     *
     * @return list<non-empty-string>
     */
    private static function images(Row $row): array
    {
        $json = Columns::textOrNull($row, 'images');
        $filenames = $json === null
            ? []
            : json_decode(
                json: $json,
                associative: true,
                flags: 0,
            );

        if (!is_array($filenames)) {
            throw new UnexpectedValueException('The column images is not a list');
        }

        $images = [];

        foreach (array_slice(
            array: $filenames,
            offset: 0,
            length: self::MAX_IMAGES,
            preserve_keys: false,
        ) as $filename) {
            if (!is_string($filename) || $filename === '') {
                throw new UnexpectedValueException('The column images has something other than filenames');
            }

            $images[] = $filename;
        }

        return $images;
    }

    /**
     * @param array<string, int|float|string> $parameters
     * @return list<Row>
     */
    private function rows(string $sql, array $parameters): array
    {
        $result = $this->postgresDatabase->query(Statement::of($sql, $parameters));

        return $result instanceof Failure
            ? throw new RuntimeException("Reading venues broke the constraint {$result->error->constraint}")
            : $result->value;
    }
}
