<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use App\Framework\Session\FormTokenHandler;
use App\Framework\Session\SessionListManager;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;
use Tests\Traits\ConstantAccessTrait;

final class FormTokenHandlerTest extends TestCase
{
    use ConstantAccessTrait;

    private FormTokenHandler $formTokenHandler;

    #[Override]
    protected function setUp(): void
    {
        $this->formTokenHandler = new FormTokenHandler(new SessionListManager(new ArraySession()));
    }

    public function test_a_missing_token_is_invalid(): void
    {
        $this->assertFalse($this->formTokenHandler->isValidToken(key: 'a-key', token: null));
    }

    public function test_a_token_that_was_never_issued_is_invalid(): void
    {
        $this->assertFalse($this->formTokenHandler->isValidToken('a-key', 'abc123'));
    }

    public function test_an_issued_token_is_valid_for_its_key(): void
    {
        $token = $this->formTokenHandler->createToken('a-key');

        $this->assertTrue($this->formTokenHandler->isValidToken('a-key', $token));
    }

    public function test_a_token_is_valid_only_once(): void
    {
        $token = $this->formTokenHandler->createToken('a-key');
        $this->assertTrue($this->formTokenHandler->isValidToken('a-key', $token));

        $this->assertFalse($this->formTokenHandler->isValidToken('a-key', $token));
    }

    public function test_a_token_is_invalid_for_another_key(): void
    {
        $token = $this->formTokenHandler->createToken('a-key');

        $this->assertFalse($this->formTokenHandler->isValidToken('another-key', $token));
    }

    public function test_only_the_newest_tokens_for_a_key_stay_valid(): void
    {
        /** @var int */
        $maxTokens = self::getConstantValue(FormTokenHandler::class, 'MAX_TOKENS');

        $oldest = $this->formTokenHandler->createToken('a-key');
        $newer = [];

        for ($i = 0; $i < $maxTokens; ++$i) {
            $newer[] = $this->formTokenHandler->createToken('a-key');
        }

        $this->assertFalse($this->formTokenHandler->isValidToken('a-key', $oldest));

        foreach ($newer as $token) {
            $this->assertTrue($this->formTokenHandler->isValidToken('a-key', $token));
        }
    }

    public function test_a_token_is_a_256_bit_hex_string(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $this->formTokenHandler->createToken('a-key'));
    }

    public function test_every_token_is_different(): void
    {
        $tokens = [
            $this->formTokenHandler->createToken('key1'),
            $this->formTokenHandler->createToken('key1'),
            $this->formTokenHandler->createToken('key2'),
        ];

        $this->assertSame($tokens, array_unique($tokens));
    }
}
