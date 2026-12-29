<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Routing\RouteNotFoundException;
use App\IpLocation\IpLocations;
use App\IpLocation\ServedArea;
use App\Models\Town;
use App\Repositories\TownRepository;
use App\Session\TownSessionStore;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;
use IanFlanagan\PhpResultType\Success;

final readonly class TownResolver
{
    public function __construct(
        private TownGeoService $townGeoService,
        private TownRepository $townRepository,
        private TownSessionStore $townSessionStore,
        private IpLocations $ipLocations,
        private Log $log,
    ) {
    }

    /**
     * Return a town for the List or Map views.
     *
     * Selection order:
     * 1. The town specified in the request URL
     * 2. The last town specified by the user (in List or Map views)
     * 3. The town closest to the user's IP address (UK only)
     * 4. The default town (London)
     *
     * @param string $townStr Town name from the request URL, or empty if none
     * @param ?non-empty-string $ip Client IP address, used for step 3
     * @throws RouteNotFoundException If $townStr is not empty and matches no town
     */
    public function resolve(string $townStr, ?string $ip): Town
    {
        // If a town was specified in the request, return it
        if ($townStr !== '') {
            $town = $this->townRepository->findByNameUrlLower($townStr);

            if ($town instanceof Town) {
                $this->townSessionStore->saveLastSpecifiedTown($town);
                return $town;
            }

            // If an invalid town was specified, return 404
            throw new RouteNotFoundException();
        }

        // Otherwise, from cache, try to return the town last specified by the user
        $town = $this->townSessionStore->findLastSpecifiedTown();

        if ($town instanceof Town) {
            return $town;
        }

        // Otherwise, from cache, try to return the closest town to the user's IP address
        $town = $this->townSessionStore->findIpTown();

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
            $town = $this->townGeoService->getClosestTown($result->value->lat, $result->value->lng);
            $this->townSessionStore->saveIpTown($town);
            return $town;
        }

        // Otherwise, return default town (London)
        $town = $this->townRepository->getDefault();
        $this->townSessionStore->saveIpTown($town);

        return $town;
    }
}
