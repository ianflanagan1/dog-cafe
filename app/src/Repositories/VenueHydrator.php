<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\VenueType;
use App\Framework\Support\StandardTypes;
use App\Framework\Support\Time;
use App\Models\Venue;
use App\OpeningHours\LocalTime;
use UnexpectedValueException;

/**
 * @phpstan-import-type PosInt from StandardTypes
 *
 * @phpstan-import-type VenueMinimalForHtml from Venue
 * @phpstan-import-type VenueMinimalFromDatabase from Venue
 * @phpstan-import-type VenueMinimalForCache from Venue
 * @phpstan-import-type VenueFull from Venue
 * @phpstan-import-type VenueFullFromDatabase from Venue
 * @phpstan-import-type OpenClose from Venue
 */
final class VenueHydrator
{
    /**
     * @param VenueMinimalFromDatabase $venue
     * @return VenueMinimalForCache
     */
    public static function processTypes(array $venue): array
    {
        $processed = [...$venue, 'types' => VenueType::getCacheArray(self::types($venue))];
        unset($processed['is_cafe'], $processed['is_restaurant'], $processed['is_bar']);

        return $processed;
    }

    /**
     * @param VenueMinimalForCache $venue
     * @return VenueMinimalForHtml
     */
    public static function processOpeningTimes(array $venue, LocalTime $localTime): array
    {
        return [
            'ext_id'      => $venue['ext_id'],
            'name'        => $venue['name'],
            'image'       => $venue['image'],
            'types'       => $venue['types'],
            ...self::openingAt($venue, $localTime),
        ];
    }

    /**
     * Whether the venue is open at a time, and when that next changes: "5:00 pm" when it closes, "at 9:00 am",
     * "tomorrow 9:00 am" or "Monday 9:00 am" when it opens, or "-" when it never does.
     *
     * @param VenueMinimalForCache $venue
     * @return array{open: bool, change_time: non-empty-string}
     */
    public static function openingAt(array $venue, LocalTime $localTime): array
    {
        $time  = $localTime->hoursAndMinutes();
        $today = $localTime->day;

        $openTime = $venue[Venue::COLUMN_PREFIX_OPEN_TIME . $today];
        $closeTime = $venue[Venue::COLUMN_PREFIX_CLOSE_TIME . $today];

        // Venue is currently closed and will open today
        if ($openTime !== null && $time < $openTime) {
            return ['open' => false, 'change_time' => 'at ' . Time::militaryToCivilianTime($openTime)];
        }

        // Venue is currently open
        if ($closeTime !== null && $time < $closeTime) {
            return ['open' => true, 'change_time' => Time::militaryToCivilianTime($closeTime)];
        }

        return ['open' => false, 'change_time' => self::nextOpening($venue, $today)];
    }

    /**
     * @param VenueFullFromDatabase $venue
     * @param list<PosInt> $favourites
     * @return VenueFull
     */
    public static function processFull(array $venue, array $favourites): array
    {
        $openClose = self::getOpenClose($venue);

        // Limit to 7 images
        if ($venue['images'] !== null) {
            $images = json_decode(
                json: $venue['images'],
                associative: true,
                flags: 0,
            );

            if (!is_array($images) || !array_is_list($images)) {
                throw new UnexpectedValueException("The images of venue {$venue['id']} are not a list");
            }

            /** @phpstan-var list<non-empty-string> */
            $images = array_slice(
                array: $images,
                offset: 0,
                length: 7,
            );

        } else {
            $images = [];
        }

        $fav = in_array(
            needle: $venue['id'],
            haystack: $favourites,
            strict: true,
        )
            ? 1
            : 0;

        return [
            ...$venue,
            'images' => $images,
            'fav' => $fav,
            'openClose' => $openClose,
            'types' => VenueType::getCacheArray(self::types($venue)),
        ];
    }

    /**
     * @param VenueMinimalForCache $venue
     * @param int<0, 6> $today
     * @return non-empty-string
     */
    private static function nextOpening(array $venue, int $today): string
    {
        for ($daysAhead = 1; $daysAhead <= 7; ++$daysAhead) {
            $day = ($today + $daysAhead) % 7;
            $openTime = $venue[Venue::COLUMN_PREFIX_OPEN_TIME . $day];

            if ($openTime !== null) {
                $dayName = $daysAhead === 1
                    ? 'tomorrow'
                    : Time::dayIntToString($day);

                return $dayName . ' ' . Time::militaryToCivilianTime($openTime);
            }
        }

        return '-';
    }

    /**
     * @param array{is_cafe: bool, is_restaurant: bool, is_bar: bool, ...} $venue
     * @return list<VenueType>
     */
    private static function types(array $venue): array
    {
        return array_values(array_filter(
            array: VenueType::cases(),
            callback: static fn (VenueType $venueType): bool => $venue[$venueType->dbColumn()],
        ));
    }

    /**
     * @param VenueFullFromDatabase $venue
     * @return list<OpenClose>
     */
    private static function getOpenClose(array $venue): array
    {
        $output = [];

        for ($day = 0; $day < 7; ++$day) {
            $output[] = self::getOpenCloseByDay($venue, $day);
        }

        return $output;
    }

    /**
     * @param VenueFullFromDatabase $venue
     * @param int<0,6> $day
     * @return OpenClose
     */
    private static function getOpenCloseByDay(array $venue, int $day): array
    {
        $openTime = $venue[Venue::COLUMN_PREFIX_OPEN_TIME . $day];

        if ($openTime === null) {
            return [
                'day'   => Time::dayIntToString($day),
                'time'  => 'closed',
            ];

        }

        $closeTime = $venue[Venue::COLUMN_PREFIX_CLOSE_TIME . $day];

        if ($closeTime === null) {
            throw new UnexpectedValueException("Venue {$venue['id']} opens on day {$day} but never closes");
        }

        return [
            'day'   => Time::dayIntToString($day),
            'time'  => Time::militaryToCivilianTime($openTime) . ' - ' . Time::militaryToCivilianTime($closeTime),
        ];
    }
}
