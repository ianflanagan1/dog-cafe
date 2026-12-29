<?php

declare(strict_types=1);

namespace App\Views;

use App\Enums\OpeningFilter;
use App\Enums\VenueType;
use App\Framework\Support\StandardTypes;
use App\Framework\View\Page;
use App\Http\DTOs\ListPageUrls;
use App\Models\Town;
use App\Models\Venue;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use Override;

/**
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 * @phpstan-import-type VenueMinimalForHtml from Venue
 */
final readonly class ListPage implements Page
{
    /**
     * @param PosInt $page
     * @param NonNegInt $totalPages
     * @param list<VenueMinimalForHtml> $venues
     * @param list<VenueType> $types
     */
    public function __construct(
        private Town $town,
        private int $page,
        private int $totalPages,
        private ListPageUrls $listPageUrls,
        private array $venues,
        private array $types,
        private OpeningFilter $openingFilter,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'list';
    }

    #[Override]
    public function canonical(): SafeUrl
    {
        return $this->listPageUrls->canonical;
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
                    <title>{title}</title>
                {links}
                HTML,
            values: [
                'title' => $this->town->name . "'s Dog-Friendly Cafes!",
                'links' => VenueList::headLinks($this->listPageUrls),
            ],
        );
    }

    #[Override]
    public function body(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <input type="hidden" id="cityUrlSetter" value="{townUrl}" />
                <input type="hidden" id="currPageSetter" value="{page}" />
                <input type="hidden" id="totalPagesSetter" value="{totalPages}" />
                  <div id="pageContent">
                    <div class="header"></div>
                    <div id="header">
                      <div>Dog-friendly places in {town}</div>
                      <div class="mobile-only">
                        <span id="filterButton">Filters</span>
                      </div>
                    </div>
                {list}
                  </div>
                </div>
                <div id="panel" class="mobile-hide">
                  <div id="closePanelButton" class="mobile-only">
                    <span class="close">✕</span>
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
                  <!--
                  <div class="section">
                    <div id="getLocation">LOCATION</div>
                  </div>
                  <div class="section">
                    <div class="title">Order by</div>
                    <label class="radio" for="orderBySmart">
                      <input type="radio" name="order_by" />
                      <div>Smart</div>
                    </label>
                    <label class="radio" for="orderByDistance">
                    <input type="radio" name="order_by" />
                    <div>Distance</div>
                    </label>
                  </div>
                  -->
                </div>
                HTML,
            values: [
                'townUrl'           => $this->town->nameUrl,
                'page'              => $this->page,
                'totalPages'        => $this->totalPages,
                'town'              => $this->town->name,
                'list'              => VenueList::html($this->page, $this->listPageUrls, $this->venues),
                'cafeChecked'       => CheckedAttribute::ofType(VenueType::Cafe, $this->types),
                'restaurantChecked' => CheckedAttribute::ofType(VenueType::Restaurant, $this->types),
                'barChecked'        => CheckedAttribute::ofType(VenueType::Bar, $this->types),
                'openNowChecked'    => CheckedAttribute::ofOpenNow($this->openingFilter),
            ],
        );
    }
}
