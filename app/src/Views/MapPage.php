<?php

declare(strict_types=1);

namespace App\Views;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\View\Page;
use App\Towns\Town;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;

final readonly class MapPage implements Page
{
    /**
     * @param ImmutableList<VenueType> $types
     */
    public function __construct(
        private Town $town,
        private ImmutableList $types,
        private OpeningFilter $openingFilter,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'map';
    }

    #[Override]
    public function hasSearch(): bool
    {
        return true;
    }

    #[Override]
    public function head(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                    <title>Map</title>
                    <link rel="canonical" href="{canonical}" />
                HTML,
            values: [
                'canonical' => $this->canonical(),
            ],
        );
    }

    #[Override]
    public function body(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <input type="hidden" id="latSetter" value="{lat}" />
                <input type="hidden" id="lngSetter" value="{lng}" />
                <input type="hidden" id="zoomSetter" value="{zoom}" />
                <div id="page">
                    <div class="header"></div>
                    <div id="main">
                        <div id="panel" class="mobile-hide">
                            <div class="mobile-only">
                                <div id="closePanelButton" class="close">✕</div>
                            </div>
                            <div class="section">
                                <div class="title">Filters</div>
                                <label class="check" for="typesCafes">
                                    <input type="checkbox" id="typesCafes" name="typesCafes" {cafeChecked}/>
                                    <span>Cafes</span>
                                </label>
                                <label class="check" for="typesRestaurants">
                                    <input type="checkbox" id="typesRestaurants" name="typesRestaurants" {restaurantChecked}/>
                                    <span>Restaurants</span>
                                </label>
                                <label class="check" for="typesBars">
                                    <input type="checkbox" id="typesBars" name="typesBars" {barChecked}/>
                                    <span>Bars/Pubs</span>
                                </label>
                            </div>
                            <div class="section">
                                <label class="check" for="openNow">
                                    <input type="checkbox" id="openNow" name="open_now" {openNowChecked}/>
                                    <span>Open now</span>
                                </label>
                            </div>
                            <div class="section">
                                <div id="getLocation">
                                    <img src="/images/core/nearby.svg" />
                                    <span>Nearby</span>
                                </div>
                            </div>
                        </div>
                        <div id="map"></div>
                    </div>
                </div>

                <div id="venueBox">
                    <div class="desktop-only">
                        <span id="closeVenueBox" class="close">✕</span>
                    </div>
                    <div id="venueBoxContent"></div>
                    <a id="seeVenue" class="desktop-only">See details</a>
                </div>
                <a id="filterButton">
                    <div>Filters</div>
                </a>
                HTML,
            values: [
                'lat'               => $this->town->lat,
                'lng'               => $this->town->lng,
                'zoom'              => $this->town->zoomLevel(),
                'cafeChecked'       => CheckedAttribute::ofType(VenueType::Cafe, $this->types),
                'restaurantChecked' => CheckedAttribute::ofType(VenueType::Restaurant, $this->types),
                'barChecked'        => CheckedAttribute::ofType(VenueType::Bar, $this->types),
                'openNowChecked'    => CheckedAttribute::ofOpenNow($this->openingFilter),
            ],
        );
    }

    private function canonical(): SafeUrl
    {
        return SafeUrl::fromLiteral('/map');
    }
}
