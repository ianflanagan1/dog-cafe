<?php

declare(strict_types=1);

namespace App\Views;

use App\Favourites\FavouriteState;
use App\Framework\Session\LoginState;
use App\Framework\Support\BuiltUrl;
use App\Framework\Support\Time;
use App\Framework\View\Page;
use App\OpeningHours\OpenBetween;
use App\Venues\VenueDetails;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtml;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeHtmlAttributes;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;

final readonly class VenuePage implements Page
{
    public function __construct(
        private VenueDetails $venue,
        private FavouriteState $favouriteState,
        private LoginState $loginState,
    ) {
    }

    #[Override]
    public function assetName(): string
    {
        return 'venue';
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
                    <title>{name} - Dog Cafe</title>
                    <link rel="canonical" href="{canonical}" />
                HTML,
            values: [
                'name'      => $this->venue->name,
                'canonical' => $this->canonical(),
            ],
        );
    }

    #[Override]
    public function body(): SafeHtml
    {
        $venue = $this->venue;

        return SafeHtml::fill(
            template: <<<'HTML'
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
                HTML,
            values: [
                'lat'          => $venue->lat,
                'lng'          => $venue->lng,
                'fav'          => $this->favouriteState === FavouriteState::Saved ? 1 : 0,
                'extId'        => $venue->extId,
                'images'       => $this->images(),
                'name'         => $venue->name,
                'favourite'    => $this->favourite(),
                'types'        => VenueTypeTags::html($venue->types),
                'street'       => is_string($venue->street) ? $venue->street : null,
                'area'         => is_string($venue->area)
                    ? SafeHtml::fill('<span>{area}</span>', ['area' => $venue->area])
                    : null,
                'town'         => $venue->town,
                'phone'        => is_string($venue->publicPhone) ? $venue->publicPhone : null,
                'website'      => $this->website(),
                'openingTimes' => $this->openingTimes(),
            ],
        );
    }

    /**
     * The images in four columns at most. Of the up to 7 a venue has, those past the fourth make the last columns stack two.
     *
     * @param ImmutableList<non-empty-string> $images
     * @return ImmutableList<ImmutableList<non-empty-string>>
     */
    private static function columns(ImmutableList $images): ImmutableList
    {
        return match ($images->size()) {
            5       => self::stackedAfter(single: 3, images: $images),
            6       => self::stackedAfter(single: 2, images: $images),
            7       => self::stackedAfter(single: 1, images: $images),
            default => $images->chunk(1),
        };
    }

    /**
     * Columns of one image each for that many, and then of two.
     *
     * @param int<1, max> $single
     * @param ImmutableList<non-empty-string> $images
     * @return ImmutableList<ImmutableList<non-empty-string>>
     */
    private static function stackedAfter(int $single, ImmutableList $images): ImmutableList
    {
        return $images->take($single)->chunk(1)->concat($images->drop($single)->chunk(2));
    }

    private function canonical(): SafeUrl
    {
        return BuiltUrl::of('/venue/' . $this->venue->humanUrl);
    }

    private function images(): ?SafeHtml
    {
        $images = $this->venue->images;

        if ($images->isEmpty()) {
            return null;
        }

        $gap = $images->size() === 1
            ? ''
            : "\n                    ";
        $columns = self::columns($images)->map(
            fn (ImmutableList $column): SafeHtml => $this->imageColumn($column, $gap),
        );

        return SafeHtml::fill('<div id="images">{columns}</div>', ['columns' => SafeHtml::concat($columns->items)]);
    }

    /**
     * @param ImmutableList<non-empty-string> $images
     */
    private function imageColumn(ImmutableList $images, string $gap): SafeHtml
    {
        $tags = $images->map(
            static fn (string $image): SafeHtml => SafeHtml::fill(
                template: "\n                        " . '<img src="/images/mid/{image}" loading="lazy" />',
                values: ['image' => $image],
            ),
        );

        return SafeHtml::fill(
            template: "<div{class}>{images}\n                    </div>{gap}",
            values: [
                'class'  => $images->size() > 1 ? SafeHtmlAttributes::fill(template: ' class="double"', values: []) : null,
                'images' => SafeHtml::concat($tags->items),
                'gap'    => $gap,
            ],
        );
    }

    private function favourite(): SafeHtml
    {
        if ($this->loginState === LoginState::LoggedOut) {
            return SafeHtml::fill(
                template: '<a href="/login?location={location}"><img src="/images/core/fav-off.svg" /></a>',
                values: [
                    'location' => urlencode($this->canonical()->address),
                ],
            );
        }

        return SafeHtml::fill(
            template: '<div id="favButton"><img src="/images/core/{icon}.svg" /></div>',
            values: [
                'icon' => $this->favouriteState === FavouriteState::Saved ? 'fav-on' : 'fav-off',
            ],
        );
    }

    /**
     * Links only a web address, as the text comes from the database.
     */
    private function website(): ?SafeHtml
    {
        $result = SafeUrl::parseWebAddress(is_string($this->venue->website) ? $this->venue->website : '');

        return $result instanceof Success
            ? SafeHtml::fill('<a href="{url}">Website</a>', ['url' => $result->value])
            : null;
    }

    private function openingTimes(): SafeHtml
    {
        $rows = [];

        for ($day = 0; $day < 7; ++$day) {
            $openBetween = $this->venue->openingHours->byDay[$day] ?? null;
            $rows[] = SafeHtml::fill(
                template: <<<'HTML'
                    <tr>
                                                    <td>{day}</td>
                                                    <td>{time}</td>
                                                </tr>
                    HTML,
                values: [
                    'day'  => Time::dayIntToString($day),
                    'time' => $openBetween instanceof OpenBetween
                        ? Time::militaryToCivilianTime($openBetween->opens) . ' - ' . Time::militaryToCivilianTime(
                            $openBetween->closes,
                        )
                        : 'closed',
                ],
            );
        }

        return SafeHtml::concat($rows);
    }
}
