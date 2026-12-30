<?php

declare(strict_types=1);

namespace Tests\Unit\Venues;

use App\Venues\VenueReference;
use IanFlanagan\PhpHttpServer\RequestFields;
use IanFlanagan\PhpResultType\Success;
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

    public function test_text_with_anything_else_in_it_is_not_a_human_url(): void
    {
        $this->assertFalse(VenueReference::mightBeHumanUrl('the/dog-cafe'));
        $this->assertFalse(VenueReference::mightBeHumanUrl(''));
    }

    public function test_an_external_id_is_read_from_a_request(): void
    {
        $this->assertSame('eef4d94e4a779554c6a3b9', $this->read('ext_id=eef4d94e4a779554c6a3b9'));
        $this->assertSame('`ext_id` is required', $this->read(''));
        $this->assertSame('`ext_id` is required', $this->read('ext_id='));
        $this->assertSame('Value given for `ext_id` is not valid', $this->read('ext_id=1'));
    }

    public function test_22_letters_and_digits_might_be_an_external_id(): void
    {
        $this->assertTrue(VenueReference::mightBeExtId('eef4d94e4a779554c6a3b9'));
        $this->assertFalse(VenueReference::mightBeExtId('eef4d94e4a779554c6a3b'));
        $this->assertFalse(VenueReference::mightBeExtId('eef4d94e4a779554c6a3-9'));
    }

    /**
     * The ID that the query has, or the message of its error.
     */
    private function read(string $query): string
    {
        $result = VenueReference::extIdIn(RequestFields::fromUrlEncoded($query));

        return $result instanceof Success ? $result->value : $result->error->message;
    }
}
