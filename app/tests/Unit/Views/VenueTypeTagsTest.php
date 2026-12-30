<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use App\Enums\VenueType;
use App\Views\VenueTypeTags;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;

final class VenueTypeTagsTest extends TestCase
{
    public function test_each_type_has_a_tag_in_order(): void
    {
        $this->assertSame(
            "<div class=\"types-holder\">\n    <div class=\"restaurant\">Restaurant</div><div class=\"cafe\">Cafe</div>\n</div>",
            VenueTypeTags::html(ImmutableList::fromArray([VenueType::Restaurant, VenueType::Cafe]))?->markup,
        );
    }

    public function test_no_types_have_no_tags(): void
    {
        $this->assertNull(VenueTypeTags::html(ImmutableList::empty()));
    }
}
