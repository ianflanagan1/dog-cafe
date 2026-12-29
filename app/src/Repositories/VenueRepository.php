<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OpeningFilter;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Framework\Database\GenericRepository;
use App\Framework\Database\SqlWhere;
use App\Framework\Support\StandardTypes;
use App\Models\Venue;
use App\OpeningHours\LocalTime;
use UnexpectedValueException;

/**
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type VenueMinimalFromDatabase from Venue
 * @phpstan-import-type VenueMinimalForHtml from Venue
 * @phpstan-import-type VenueFullFromDatabase from Venue
 * @phpstan-import-type VenueMapRaw from Venue
 *
 * @phpstan-type VenuePageRaw array{
 *      total_pages: NonNegInt,
 *      venues: list<VenueMinimalFromDatabase>,
 * }
 *
 * @phpstan-type VenuePage array{
 *      total_pages: NonNegInt,
 *      venues: list<VenueMinimalForHtml>,
 * }
 */
final readonly class VenueRepository
{
    private const string COLUMNS_FULL = 'id, ext_id, name, human_url, town, lat, lng, images, is_cafe, is_restaurant, is_bar,
        open_0, close_0, open_1, close_1, open_2, close_2, open_3, close_3, open_4, close_4, open_5, close_5, open_6, close_6,
        street, area, locality, region, postcode, public_phone, website';

    private const string COLUMNS_MINIMAL = 'ext_id, name, image, is_cafe, is_restaurant, is_bar,
        open_0, close_0, open_1, close_1, open_2, close_2, open_3, close_3, open_4, close_4, open_5, close_5, open_6, close_6';

    private const string COLUMNS_MAP = 'ext_id, lat, lng';

    public function __construct(
        private GenericRepository $genericRepository,
    ) {
    }

    /**
     * @param list<VenueType> $types
     */
    public static function getWhereForMap(float $lat1, float $lat2, float $lng1, float $lng2, array $types, OpeningFilter $openingFilter, LocalTime $localTime): SqlWhere
    {
        $sqlWhere = new SqlWhere(
            statements: ['active = true', 'lat BETWEEN ? AND ?', 'lng BETWEEN ? AND ?'],
            parameters: [min($lat1, $lat2), max($lat1, $lat2), min($lng1, $lng2), max($lng1, $lng2)],
        );

        return self::commonWhereStatements(
            sqlWhere: $sqlWhere,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
            townId: null,
        );
    }

    /**
     * @param list<VenueType> $types
     * @param ?PosInt $townId
     */
    public static function getWhereForList(?int $townId, array $types, OpeningFilter $openingFilter, LocalTime $localTime): SqlWhere
    {
        $sqlWhere = new SqlWhere(statements: ['active = true'], parameters: []);
        return self::commonWhereStatements(
            sqlWhere: $sqlWhere,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
            townId: $townId,
        );
    }

    /**
     * Unlike the others, this includes venues that have closed for good.
     *
     * @param list<PosInt> $favourites
     * @param list<VenueType> $types
     * @param ?PosInt $townId
     */
    public static function getWhereForFavs(array $favourites, ?int $townId, array $types, OpeningFilter $openingFilter, LocalTime $localTime): SqlWhere
    {
        $sqlWhere = new SqlWhere(
            statements: $favourites === [] ? [] : ['(id = ' . implode(' OR id = ', $favourites) . ')'],
            parameters: [],
        );

        return self::commonWhereStatements(
            sqlWhere: $sqlWhere,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
            townId: $townId,
        );
    }

    /**
     * @param non-empty-string $extId
     * @return ?VenueFullFromDatabase
     */
    public function findFullByExtId(string $extId): ?array
    {
        /** @phpstan-var ?VenueFullFromDatabase */
        $res = $this->findByExtId($extId, self::COLUMNS_FULL);
        return $res;
    }

    /**
     * @param non-empty-string $extId
     * @return ?VenueMinimalFromDatabase
     */
    public function findMinimalByExtId(string $extId): ?array
    {
        /** @phpstan-var ?VenueMinimalFromDatabase */
        $res = $this->findByExtId($extId, self::COLUMNS_MINIMAL);
        return $res;
    }

    /**
     * @param non-empty-string $humanUrl
     * @return ?VenueFullFromDatabase
     */
    public function findFullByHumanUrl(string $humanUrl): ?array
    {
        /** @phpstan-var ?VenueFullFromDatabase */

        $res = $this->genericRepository->findRow(
            columns: self::COLUMNS_FULL,
            table: Venue::TABLE,
            where: 'human_url',
            parameter: $humanUrl,
        );

        return $res;
    }

    /**
     * @param non-empty-string $extId
     * @return ?PosInt
     */
    public function findIdByExtId(string $extId): ?int
    {
        $res = $this->genericRepository->findValue(
            selectColumn: 'id',
            table: Venue::TABLE,
            where: 'ext_id',
            parameter: $extId,
        );

        if ($res === null) {
            return null;
        }

        if (!is_int($res) || $res < 1) {
            throw new UnexpectedValueException("The ID of venue {$extId} is not a positive integer");
        }

        return $res;
    }

    /**
     * @param PosInt $page
     * @param PosInt $pageSize
     * @return list<VenueMinimalFromDatabase>
     */
    public function fetch(int $page, int $pageSize, SqlWhere $sqlWhere, VenueOrderBy $venueOrderBy): array
    {
        /** @phpstan-var list<VenueMinimalFromDatabase> */

        $res = $this->genericRepository->fetchRowsWithSqlWhere(
            columns: self::COLUMNS_MINIMAL,
            table: Venue::TABLE,
            sqlWhere: $sqlWhere,
            orderBy: $venueOrderBy->getString(),
            limit: $pageSize,
            offset: $pageSize * ($page - 1),
        );

        return $res;
    }

    /**
     * @param PosInt $townId
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return VenuePageRaw
     */
    public function getVenuePageRawForList(
        int $townId,
        int $page,
        int $pageSize,
        array $types,
        OpeningFilter $openingFilter,
        VenueOrderBy $venueOrderBy,
        LocalTime $localTime,
    ): array {
        $sqlWhere = self::getWhereForList(
            townId: $townId,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
        );
        $totalPages = $this->getTotalPages($pageSize, $sqlWhere);

        if (!GenericRepository::pageHasItems($totalPages, $page)) {
            $items = [];

        } else {
            $items = $this->fetch(
                page: $page,
                pageSize: $pageSize,
                sqlWhere: $sqlWhere,
                venueOrderBy: $venueOrderBy,
            );
        }

        return ['total_pages' => $totalPages, 'venues' => $items];
    }

    /**
     * @param PosInt $pageSize
     * @return NonNegInt
     */
    public function getTotalPages(int $pageSize, SqlWhere $sqlWhere): int
    {
        return $this->genericRepository->getTotalPages(
            sqlWhere: $sqlWhere,
            table: Venue::TABLE,
            pageSize: $pageSize,
        );
    }

    /**
     * @param list<PosInt> $favourites
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return VenuePageRaw
     */
    public function getVenuePageRawForFavs(array $favourites, int $page, int $pageSize, array $types, OpeningFilter $openingFilter, VenueOrderBy $venueOrderBy, LocalTime $localTime): array
    {
        if ($favourites === []) {
            return ['total_pages' => 0, 'venues' => []];
        }

        $sqlWhere = self::getWhereForFavs(
            favourites: $favourites,
            townId: null,
            types: $types,
            openingFilter: $openingFilter,
            localTime: $localTime,
        );
        $totalPages = $this->genericRepository->getTotalPages(
            sqlWhere: $sqlWhere,
            table: Venue::TABLE,
            pageSize: $pageSize,
        );

        $items = $this->fetch(
            page: $page,
            pageSize: $pageSize,
            sqlWhere: $sqlWhere,
            venueOrderBy: $venueOrderBy,
        );

        return ['total_pages' => $totalPages, 'venues' => $items];
    }

    /**
     * @param list<VenueType> $types
     * @return list<VenueMapRaw>
     */
    public function fetchForMap(float $lat1, float $lat2, float $lng1, float $lng2, array $types, OpeningFilter $openingFilter, LocalTime $localTime): array
    {
        /**
         * @phpstan-var list<array{
         *     ext_id: non-empty-string,
         *     lat: string,
         *     lng: string,
         * }>
         */

        $items = $this->genericRepository->fetchRowsWithSqlWhere(
            columns: self::COLUMNS_MAP,
            table: Venue::TABLE,
            sqlWhere: self::getWhereForMap(
                lat1: $lat1,
                lat2: $lat2,
                lng1: $lng1,
                lng2: $lng2,
                types: $types,
                openingFilter: $openingFilter,
                localTime: $localTime,
            ),
            orderBy: 'lat DESC',
            limit: 0,
            offset: 0,
        );

        foreach ($items as &$item) {
            $item['lat'] = (float) $item['lat'];
            $item['lng'] = (float) $item['lng'];
        }

        /**
         * @phpstan-var list<array{
         *     ext_id: non-empty-string,
         *     lat: float,
         *     lng: float,
         * }>
         */

        return $items;
    }

    /**
     * @param list<VenueType> $types
     * @param ?PosInt $townId
     */
    private static function commonWhereStatements(SqlWhere $sqlWhere, array $types, OpeningFilter $openingFilter, LocalTime $localTime, ?int $townId): SqlWhere
    {
        $common = $sqlWhere;

        if ($townId !== null) {
            $common = $common->with(statement: "town_id = {$townId}", parameters: []);
        }

        // Every type and no type both mean any type
        if ($types !== [] && count($types) < count(VenueType::cases())) {
            $isOneOfTypes = implode(
                separator: ' OR ',
                array: array_map(static fn (VenueType $venueType): string => "{$venueType->dbColumn()} = true", $types),
            );
            $common = $common->with(statement: "({$isOneOfTypes})", parameters: []);
        }

        if ($openingFilter === OpeningFilter::OpenNow) {
            $open   = Venue::COLUMN_PREFIX_OPEN_TIME . $localTime->day;
            $close  = Venue::COLUMN_PREFIX_CLOSE_TIME . $localTime->day;

            $common = $common->with("CAST(? AS TIME) BETWEEN {$open} AND {$close}", [$localTime->time]);
        }

        return $common;
    }

    /**
     * @param non-empty-string $extId
     * @param non-empty-string $columns
     * @return VenueFullFromDatabase|VenueMinimalFromDatabase|null
     */
    private function findByExtId(string $extId, string $columns): ?array
    {
        /** @phpstan-var VenueFullFromDatabase|VenueMinimalFromDatabase|null */

        $res = $this->genericRepository->findRow(
            columns: $columns,
            table: Venue::TABLE,
            where: 'ext_id',
            parameter: $extId,
        );

        return $res;
    }
}
