<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Venue;
use PHPUnit\Framework\TestCase;

final class VenueTest extends TestCase
{
    public function test_letters_digits_and_hyphens_might_be_a_human_url(): void
    {
        $this->assertTrue(Venue::stringMightBeHumanUrl('The-Dog-Cafe-2'));
    }

    public function test_text_that_ends_in_a_newline_is_not_a_human_url(): void
    {
        $this->assertFalse(Venue::stringMightBeHumanUrl("the-dog-cafe\n"));
    }
}
