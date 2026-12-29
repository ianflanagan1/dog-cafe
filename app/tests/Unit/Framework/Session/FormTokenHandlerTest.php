<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use App\Framework\Session\FormTokenHandler;
use App\Framework\Session\SessionListManager;
use IanFlanagan\PhpRandomness\FakeRandomness;
use IanFlanagan\PhpRandomness\SystemRandomness;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;
use Tests\PrivateConstant;

final class FormTokenHandlerTest extends TestCase
{
    private FormTokenHandler $formTokenHandler;

    #[Override]
    protected function setUp(): void
    {
        $this->formTokenHandler = new FormTokenHandler(
            sessionListManager: new SessionListManager(new ArraySession()),
            randomness: new SystemRandomness(),
        );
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
        $maxTokens = PrivateConstant::value(FormTokenHandler::class, 'MAX_TOKENS');
        $this->assertIsInt($maxTokens);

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

    public function test_a_token_is_32_random_bytes_in_hexadecimal(): void
    {
        $formTokenHandler = new FormTokenHandler(
            sessionListManager: new SessionListManager(new ArraySession()),
            randomness: new FakeRandomness(str_repeat(string: "\xAB", times: 32)),
        );

        $this->assertSame(
            str_repeat(string: 'ab', times: 32),
            $formTokenHandler->createToken('a-key'),
        );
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
