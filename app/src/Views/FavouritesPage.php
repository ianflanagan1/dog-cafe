<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Support\StandardTypes;
use App\Framework\View\Page;
use App\Http\DTOs\ListPageUrls;
use App\Venues\ListedVenue;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;

/**
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type NonNegInt from StandardTypes
 */
final readonly class FavouritesPage implements Page
{
    /**
     * @param PosInt $page
     * @param NonNegInt $totalPages
     * @param ImmutableList<ListedVenue> $venues
     */
    public function __construct(
        private int $page,
        private int $totalPages,
        private ListPageUrls $listPageUrls,
        private ImmutableList $venues,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'favs';
    }

    #[Override]
    public function hasSearch(): bool
    {
        return false;
    }

    #[Override]
    public function head(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                    <title>Favourites</title>
                {links}
                HTML,
            values: [
                'links' => VenueList::headLinks($this->listPageUrls),
            ],
        );
    }

    #[Override]
    public function body(): SafeHtml
    {
        return SafeHtml::fill(
            template: <<<'HTML'
                <input type="hidden" id="currPageSetter" value="{page}" />
                <input type="hidden" id="totalPagesSetter" value="{totalPages}" />
                  <div id="pageContent">
                    <div class="header"></div>
                    <div id="header">
                      <div>Saved favourites</div>
                    </div>
                {list}
                  </div>
                </div>
                HTML,
            values: [
                'page'       => $this->page,
                'totalPages' => $this->totalPages,
                'list'       => VenueList::html(
                    page: $this->page,
                    listPageUrls: $this->listPageUrls,
                    venues: $this->venues,
                ),
            ],
        );
    }
}
