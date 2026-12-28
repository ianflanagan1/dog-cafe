<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\View\Html;
use App\Framework\View\Page;
use App\Models\Venue;
use Override;

/**
 * @phpstan-import-type VenueFull from Venue
 */
final readonly class VenuePage implements Page
{
    /**
     * @param VenueFull $venue
     */
    public function __construct(
        private array $venue,
        private bool $loggedIn,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'venue';
    }

    #[Override]
    public function canonical(): string
    {
        return '/venue/' . $this->venue['human_url'];
    }

    #[Override]
    public function hasSearch(): bool
    {
        return true;
    }

    #[Override]
    public function head(): Html
    {
        return Html::fill(<<<'HTML'
                <title>{name} - Dog Cafe</title>
                <link rel="canonical" href="{canonical}" />
            HTML, [
            'name'      => $this->venue['name'],
            'canonical' => $this->canonical(),
        ]);
    }

    #[Override]
    public function body(): Html
    {
        $venue = $this->venue;

        return Html::fill(<<<'HTML'
            <input type="hidden" id="latSetter" value="{lat}" />
            <input type="hidden" id="lngSetter" value="{lng}" />
            <input type="hidden" id="favSetter" value="{fav}" />
            <input type="hidden" id="extIdSetter" value="{extId}" />
            <div id="page">
                <div class="header"></div>
                {images}    <div id="content">
                    <div id="title">
                        <div>{name}</div>
                        {favourite}        </div>
                    {types}        <div id="flexiColumns">
                        <div>
                            <div id="street">{street}</div>
                            <div id="area">
                                {area}                    <span>{town}</span>
                            </div>
                        </div>
                        <div>
                            <div id="phone">{phone}</div>
                            {website}            </div>
                    </div>
                    <div id="strictColumns">
                        <div>
                            <table>
                                {openingTimes}                </table>
                        </div>
                        <div id="map"></div>
                    </div>
                </div>
            </div>
            HTML, [
            'lat'          => $venue['lat'],
            'lng'          => $venue['lng'],
            'fav'          => $venue['fav'],
            'extId'        => $venue['ext_id'],
            'images'       => $this->images(),
            'name'         => $venue['name'],
            'favourite'    => $this->favourite(),
            'types'        => VenueTypeTags::html($venue['types']),
            'street'       => $venue['street'],
            'area'         => $venue['area'] !== null
                ? Html::fill('<span>{area}</span>', ['area' => $venue['area']])
                : null,
            'town'         => $venue['town'],
            'phone'        => $venue['public_phone'],
            'website'      => $this->website(),
            'openingTimes' => $this->openingTimes(),
        ]);
    }

    private function images(): ?Html
    {
        $images = $this->venue['images'];

        if ($images === []) {
            return null;
        }

        // How many images each column stacks, for up to the 7 images VenueHydrator keeps
        $columnSizes = match (count($images)) {
            1 => [1],
            2 => [1, 1],
            3 => [1, 1, 1],
            4 => [1, 1, 1, 1],
            5 => [1, 1, 1, 2],
            6 => [1, 1, 2, 2],
            7 => [1, 2, 2, 2],
            default => [],
        };

        $columns = [];
        $offset = 0;

        foreach ($columnSizes as $columnSize) {
            $columns[] = $this->imageColumn(array_slice($images, $offset, $columnSize), isOnly: count($columnSizes) === 1);
            $offset += $columnSize;
        }

        return Html::fill('<div id="images">{columns}</div>', ['columns' => Html::concat($columns)]);
    }

    /**
     * @param list<non-empty-string> $images
     */
    private function imageColumn(array $images, bool $isOnly): Html
    {
        $tags = array_map(static fn (string $image): Html => Html::fill(
            "\n                        " . '<img src="/images/mid/{image}" loading="lazy" />',
            ['image' => $image],
        ), $images);

        return Html::fill("<div{class}>{images}\n                    </div>{gap}", [
            'class'  => count($images) > 1 ? Html::fill(' class="double"', []) : null,
            'images' => Html::concat($tags),
            'gap'    => $isOnly ? null : "\n                    ",
        ]);
    }

    private function favourite(): Html
    {
        if (!$this->loggedIn) {
            return Html::fill('<a href="/login?location={location}"><img src="/images/core/fav-off.svg" /></a>', [
                'location' => urlencode($this->canonical()),
            ]);
        }

        return Html::fill('<div id="favButton"><img src="/images/core/{icon}.svg" /></div>', [
            'icon' => $this->venue['fav'] === 1 ? 'fav-on' : 'fav-off',
        ]);
    }

    /**
     * Links only a web address, since escaping doesn't stop a `javascript:` one from running when it's clicked.
     */
    private function website(): ?Html
    {
        $website = $this->venue['website'];

        if ($website === null || preg_match('#^https?://#i', $website) !== 1) {
            return null;
        }

        return Html::fill('<a href="{url}">Website</a>', ['url' => $website]);
    }

    private function openingTimes(): Html
    {
        $rows = [];

        foreach ($this->venue['openClose'] as $openClose) {
            $rows[] = Html::fill(<<<'HTML'
                <tr>
                                                <td>{day}</td>
                                                <td>{time}</td>
                                            </tr>
                HTML, ['day' => $openClose['day'], 'time' => $openClose['time']]);
        }

        return Html::concat($rows);
    }
}
