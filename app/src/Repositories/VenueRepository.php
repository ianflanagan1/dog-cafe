<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\Locality;
use App\Enums\VenueOrderBy;
use App\Enums\VenueType;
use App\Framework\Database\GenericRepository;
use App\Framework\Database\SqlWhere;
use App\Framework\Support\StandardTypes;
use App\Models\Venue;

/**
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type VenueMinimalFromDatabase from Venue
 * @phpstan-import-type VenueMinimalForHtml from Venue
 * @phpstan-import-type VenueFullFromDatabase from Venue
 * @phpstan-import-type VenueMapRaw from Venue
 *
 * @phpstan-type VenuePageRaw list{
 *      0: NonNegInt,
 *      1: list<VenueMinimalFromDatabase>,
 * }
 *
 * @phpstan-type VenuePage list{
 *      0: NonNegInt,
 *      1: list<VenueMinimalForHtml>,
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
    public static function getWhereForMap(float $lat1, float $lat2, float $lng1, float $lng2, array $types, bool $openNow): SqlWhere
    {
        $sqlWhere = new SqlWhere(statements: [], parameters: []);

        $sqlWhere->addParameter(min($lat1, $lat2));
        $sqlWhere->addParameter(max($lat1, $lat2));
        $sqlWhere->addParameter(min($lng1, $lng2));
        $sqlWhere->addParameter(max($lng1, $lng2));

        $sqlWhere->addStatement('lat BETWEEN ? AND ?');
        $sqlWhere->addStatement('lng BETWEEN ? AND ?');

        return self::commonWhereStatements(sqlWhere: $sqlWhere, types: $types, openNow: $openNow, locality: Locality::UnitedKingdom, townId: null, filterActive: true);
    }

    /**
     * @param list<VenueType> $types
     * @param ?PosInt $townId
     */
    public static function getWhereForList(?int $townId, array $types, bool $openNow): SqlWhere
    {
        $sqlWhere = new SqlWhere(statements: [], parameters: []);
        return self::commonWhereStatements(sqlWhere: $sqlWhere, types: $types, openNow: $openNow, locality: Locality::UnitedKingdom, townId: $townId, filterActive: true);
    }

    /**
     * @param list<PosInt> $favourites
     * @param list<VenueType> $types
     * @param ?PosInt $townId
     */
    public static function getWhereForFavs(array $favourites, ?int $townId, array $types, bool $openNow, bool $filterActive): SqlWhere
    {
        $sqlWhere = new SqlWhere(statements: [], parameters: []);

        if ($favourites !== []) {
            $sqlWhere->addStatement('(id = ' . implode(' OR id = ', $favourites) . ')');
        }

        return self::commonWhereStatements($sqlWhere, $types, $openNow, Locality::UnitedKingdom, $townId, $filterActive);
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
            self::COLUMNS_FULL,
            Venue::TABLE,
            'human_url',
            $humanUrl,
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
            'id',
            Venue::TABLE,
            'ext_id',
            $extId,
        );

        assert(
            $res === null
            || (is_int($res) && $res > 0),
            'ID must be null  or positive int'
        );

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
            self::COLUMNS_MINIMAL,
            Venue::TABLE,
            $sqlWhere,
            $venueOrderBy->getString(),
            $pageSize,
            $pageSize * ($page - 1),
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
        bool $openNow,
        VenueOrderBy $venueOrderBy,
    ): array {
        $sqlWhere = self::getWhereForList($townId, $types, $openNow);
        $totalPages = $this->getTotalPages($pageSize, $sqlWhere);

        if (!GenericRepository::pageHasItems($totalPages, $page)) {
            $items = [];

        } else {
            $items = $this->fetch(
                $page,
                $pageSize,
                $sqlWhere,
                $venueOrderBy,
            );
        }

        return [$totalPages, $items];
    }

    /**
     * @param PosInt $pageSize
     * @return NonNegInt
     */
    public function getTotalPages(int $pageSize, SqlWhere $sqlWhere): int
    {
        return $this->genericRepository->getTotalPages($sqlWhere, Venue::TABLE, $pageSize);
    }

    /**
     * @param list<PosInt> $favourites
     * @param PosInt $page
     * @param PosInt $pageSize
     * @param list<VenueType> $types
     * @return VenuePageRaw
     */
    public function getVenuePageRawForFavs(array $favourites, int $page, int $pageSize, array $types, bool $openNow, VenueOrderBy $venueOrderBy): array
    {
        if ($favourites === []) {
            return [0, []];
        }

        $sqlWhere = self::getWhereForFavs(favourites: $favourites, townId: null, types: $types, openNow: $openNow, filterActive: false);
        $totalPages = $this->genericRepository->getTotalPages($sqlWhere, Venue::TABLE, $pageSize);

        $items = $this->fetch(
            $page,
            $pageSize,
            $sqlWhere,
            $venueOrderBy,
        );

        return [$totalPages, $items];
    }

    /**
     * @param list<VenueType> $types
     * @return list<VenueMapRaw>
     */
    public function fetchForMap(float $lat1, float $lat2, float $lng1, float $lng2, array $types, bool $openNow): array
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
            sqlWhere: self::getWhereForMap($lat1, $lat2, $lng1, $lng2, $types, $openNow),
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
    private static function commonWhereStatements(SqlWhere $sqlWhere, array $types, bool $openNow, Locality $locality, ?int $townId, bool $filterActive): SqlWhere
    {
        // Don't return venues that are permanently closed
        if ($filterActive) {
            $sqlWhere->addStatement('active = true');
        }

        if ($townId !== null) {
            $sqlWhere->addStatement("town_id = {$townId}");
        }

        switch (count($types)) {
            case 1: $sqlWhere->addStatement("{$types[0]->dbColumn()} = true");
                break;
            case 2: $sqlWhere->addStatement("({$types[0]->dbColumn()} = true OR {$types[1]->dbColumn()} = true)");
                break;
        }

        if ($openNow) {
            $now    = $locality->now();
            $day    = (int) $now->format('w');
            $open   = Venue::COLUMN_PREFIX_OPEN_TIME . $day;
            $close  = Venue::COLUMN_PREFIX_CLOSE_TIME . $day;

            $sqlWhere->addParameter($now->format('H:i:s'));
            $sqlWhere->addStatement("CAST(? AS TIME) BETWEEN {$open} AND {$close}");
        }

        return $sqlWhere;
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
            $columns,
            Venue::TABLE,
            'ext_id',
            $extId,
        );

        return $res;
    }
}
