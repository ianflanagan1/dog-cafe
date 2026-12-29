<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Routing\RouteNotFoundException;
use App\Framework\Support\StandardTypes;
use App\IpLocation\IpLocations;
use App\IpLocation\ServedArea;
use App\Towns\Town;
use App\Towns\TownDirectory;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpResultType\Success;

/**
 * @phpstan-import-type PosInt from StandardTypes
 */
final readonly class TownResolver
{
    public function __construct(
        private TownGeoService $townGeoService,
        private TownDirectory $townDirectory,
        private IpLocations $ipLocations,
        private Log $log,
    ) {
    }

    /**
     * Return a town for the List or Map views.
     *
     * Selection order:
     * 1. The town specified in the request URL
     * 2. The town the visitor's browser remembers: the last one specified, or else the last this gave them
     * 3. The town closest to the user's IP address (UK only)
     * 4. The default town (London)
     *
     * @param string $townStr Town name from the request URL, or empty if none
     * @param ?PosInt $rememberedTownId Used for step 2
     * @param ?non-empty-string $ip Client IP address, used for step 3
     * @throws RouteNotFoundException If $townStr is not empty and matches no town
     */
    public function resolve(string $townStr, ?int $rememberedTownId, ?string $ip): Town
    {
        // An invalid town is a 404
        if ($townStr !== '') {
            return $this->townDirectory->findByNameUrlLower($townStr) ?? throw new RouteNotFoundException();
        }

        $town = $rememberedTownId !== null ? $this->townDirectory->findById($rememberedTownId) : null;

        if ($town instanceof Town) {
            return $town;
        }

        if ($ip === null) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Warning,
                message: 'A request has no client address',
                fields: [],
            ));
        }

        // Otherwise, for UK users, try to get IP address and return closest town
        $result = $ip !== null
            ? $this->ipLocations->locate($ip)
            : null;

        if ($result instanceof Success && ServedArea::includes($result->value->countryCode)) {
            return $this->townGeoService->getClosestTown($result->value->lat, $result->value->lng);
        }

        // Otherwise, return default town (London)
        return $this->townDirectory->getDefault();
    }
}
