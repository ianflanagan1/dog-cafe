<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Support\StandardTypes;
use App\Framework\Support\Url;
use App\Framework\View\Html;
use App\Http\DTOs\ListPageUrls;
use App\Models\Venue;

/**
 * One page of a paginated list of venues, with links to the pages on either side for browsers without JavaScript.
 *
 * @phpstan-import-type PosInt from StandardTypes
 * @phpstan-import-type VenueMinimalForHtml from Venue
 */
final readonly class VenueList
{
    private function __construct()
    {
    }

    /**
     * The `<head>` links to the previous, next and canonical pages.
     */
    public static function headLinks(ListPageUrls $listPageUrls): Html
    {
        return Html::fill('  {prev}  {next}    <link rel="canonical" href="{canonical}" />', [
            'prev'      => $listPageUrls->prevPageUrl instanceof Url
                ? Html::fill('<link rel="prev" href="{url}"/>' . "\n", ['url' => $listPageUrls->prevPageUrl])
                : null,
            'next'      => $listPageUrls->nextPageUrl instanceof Url
                ? Html::fill('<link rel="next" href="{url}"/>' . "\n", ['url' => $listPageUrls->nextPageUrl])
                : null,
            'canonical' => $listPageUrls->canonical,
        ]);
    }

    /**
     * @param PosInt $page
     * @param list<VenueMinimalForHtml> $venues
     */
    public static function html(int $page, ListPageUrls $listPageUrls, array $venues): Html
    {
        return Html::fill(<<<'HTML'
                <div id="pageHolder">
                  <div class="page" data-page="{page}">
                    {title}        {prev}        {venues}        {next}      </div>
                </div>
            HTML, [
            'page'   => $page,
            'title'  => $page > 1
                ? Html::fill('<div class="page-title">Page {page}</div>', ['page' => $page])
                : null,
            'prev'   => $listPageUrls->prevPageUrl instanceof Url
                ? Html::fill('<noscript><a href="{url}">Previous page</a></noscript>' . "\n", ['url' => $listPageUrls->prevPageUrl])
                : null,
            'venues' => $venues === []
                ? Html::fill('<div id="paginateNoResults">No results</div>', [])
                : Html::concat(array_map(self::venue(...), $venues)),
            'next'   => $listPageUrls->nextPageUrl instanceof Url
                ? Html::fill('<noscript><a href="{url}">Next page</a></noscript>' . "\n", ['url' => $listPageUrls->nextPageUrl])
                : null,
        ]);
    }

    /**
     * @param VenueMinimalForHtml $venue
     */
    private static function venue(array $venue): Html
    {
        return Html::fill('<a class="venue" href="/venue/{extId}"> ' . "\n" . <<<'HTML'
                {image}
                <div class="body">
                    <div>{name}</div>
                    {types}
                    <div>{time}</div>
                </div>
            </a>

            HTML, [
            'extId' => $venue['ext_id'],
            'image' => $venue['image'] !== null
                ? Html::fill('<img src="/images/small/{image}" loading="lazy" />', ['image' => $venue['image']])
                : Html::fill('<img src="/images/core/no-image.svg" />', []),
            'name'  => $venue['name'],
            'types' => VenueTypeTags::html($venue['types']),
            'time'  => Html::fill(
                $venue['open']
                    ? '<span class="open">Open</span> till {time}'
                    : '<span class="closed">Opens {time}</span>',
                ['time' => $venue['change_time']],
            ),
        ]);
    }
}
