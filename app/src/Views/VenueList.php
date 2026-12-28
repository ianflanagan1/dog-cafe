<?php

declare(strict_types=1);

namespace App\Views;

use App\Framework\Support\StandardTypes;
use App\Http\DTOs\ListPageUrls;
use App\Models\Venue;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;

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
    public static function headLinks(ListPageUrls $listPageUrls): SafeHtml
    {
        return SafeHtml::fill(
            '  {prev}  {next}    <link rel="canonical" href="{canonical}" />',
            [
                'prev'      => $listPageUrls->prevPageUrl instanceof SafeUrl
                    ? SafeHtml::fill('<link rel="prev" href="{url}"/>' . "\n", ['url' => $listPageUrls->prevPageUrl])
                    : null,
                'next'      => $listPageUrls->nextPageUrl instanceof SafeUrl
                    ? SafeHtml::fill('<link rel="next" href="{url}"/>' . "\n", ['url' => $listPageUrls->nextPageUrl])
                    : null,
                'canonical' => $listPageUrls->canonical,
            ],
        );
    }

    /**
     * @param PosInt $page
     * @param list<VenueMinimalForHtml> $venues
     */
    public static function html(int $page, ListPageUrls $listPageUrls, array $venues): SafeHtml
    {
        return SafeHtml::fill(
            <<<'HTML'
                    <div id="pageHolder">
                      <div class="page" data-page="{page}">
                        {title}        {prev}        {venues}        {next}      </div>
                    </div>
                HTML,
            [
                'page'   => $page,
                'title'  => $page > 1
                    ? SafeHtml::fill('<div class="page-title">Page {page}</div>', ['page' => $page])
                    : null,
                'prev'   => $listPageUrls->prevPageUrl instanceof SafeUrl
                    ? SafeHtml::fill(
                        '<noscript><a href="{url}">Previous page</a></noscript>' . "\n",
                        ['url' => $listPageUrls->prevPageUrl],
                    )
                    : null,
                'venues' => $venues === []
                    ? SafeHtml::fill(template: '<div id="paginateNoResults">No results</div>', values: [])
                    : SafeHtml::concat(array_map(self::venue(...), $venues)),
                'next'   => $listPageUrls->nextPageUrl instanceof SafeUrl
                    ? SafeHtml::fill(
                        '<noscript><a href="{url}">Next page</a></noscript>' . "\n",
                        ['url' => $listPageUrls->nextPageUrl],
                    )
                    : null,
            ],
        );
    }

    /**
     * @param VenueMinimalForHtml $venue
     */
    private static function venue(array $venue): SafeHtml
    {
        return SafeHtml::fill(
            '<a class="venue" href="/venue/{extId}"> ' . "\n" . <<<'HTML'
                    {image}
                    <div class="body">
                        <div>{name}</div>
                        {types}
                        <div>{time}</div>
                    </div>
                </a>

                HTML,
            [
                'extId' => $venue['ext_id'],
                'image' => $venue['image'] !== null
                    ? SafeHtml::fill('<img src="/images/small/{image}" loading="lazy" />', ['image' => $venue['image']])
                    : SafeHtml::fill(template: '<img src="/images/core/no-image.svg" />', values: []),
                'name'  => $venue['name'],
                'types' => VenueTypeTags::html($venue['types']),
                'time'  => SafeHtml::fill(
                    $venue['open']
                        ? '<span class="open">Open</span> till {time}'
                        : '<span class="closed">Opens {time}</span>',
                    ['time' => $venue['change_time']],
                ),
            ],
        );
    }
}
