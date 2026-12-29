<?php

declare(strict_types=1);

namespace Tests\Unit\Venues;

use App\Venues\VenueReference;
use PHPUnit\Framework\TestCase;

final class VenueReferenceTest extends TestCase
{
    public function test_letters_digits_and_hyphens_might_be_a_human_url(): void
    {
        $this->assertTrue(VenueReference::mightBeHumanUrl('The-Dog-Cafe-2'));
    }

    public function test_text_that_ends_in_a_newline_is_not_a_human_url(): void
    {
        $this->assertFalse(VenueReference::mightBeHumanUrl("the-dog-cafe\n"));
    }

    public function test_22_letters_and_digits_might_be_an_external_id(): void
    {
        $this->assertTrue(VenueReference::mightBeExtId('eef4d94e4a779554c6a3b9'));
        $this->assertFalse(VenueReference::mightBeExtId('eef4d94e4a779554c6a3b'));
        $this->assertFalse(VenueReference::mightBeExtId('eef4d94e4a779554c6a3-9'));
    }
}
