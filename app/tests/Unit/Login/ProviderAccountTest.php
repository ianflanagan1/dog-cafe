<?php

declare(strict_types=1);

namespace Tests\Unit\Login;

use App\Login\LoginProviderError;
use App\Login\NotGiven;
use App\Login\ProviderAccount;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProviderAccountTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{array<mixed>}>
     */
    public static function googleUsersWithoutAnEmail(): Iterator
    {
        yield 'no email' => [['name' => 'Someone']];
        yield 'an empty email' => [['email' => '']];
        yield 'an email of the wrong type' => [['email' => 5]];
    }

    /**
     * @return Iterator<non-empty-string, array{array<mixed>, LoginProviderError}>
     */
    public static function discordUsersNotNamed(): Iterator
    {
        yield 'no id' => [['email' => 'me@example.com'], LoginProviderError::NoId];
        yield 'no email' => [['id' => '1'], LoginProviderError::NoEmail];
        yield 'an empty email' => [['id' => '1', 'email' => ''], LoginProviderError::NoEmail];
    }

    public function test_a_google_user_has_the_email_name_and_picture_google_gives(): void
    {
        $account = $this->account(ProviderAccount::fromGoogleUser([
            'id'        => '1',
            'email'     => 'me@example.com',
            'name'      => 'Someone',
            'picture'   => 'https://pictures.example/a',
        ]));

        $this->assertSame('me@example.com', $account->email);
        $this->assertSame('Someone', $account->name);
        $this->assertSame('https://pictures.example/a', $account->pictureUrl);
    }

    public function test_a_google_user_may_have_no_name_or_picture(): void
    {
        $account = $this->account(ProviderAccount::fromGoogleUser(['email' => 'me@example.com', 'name' => '']));

        $this->assertSame(NotGiven::ByProvider, $account->name);
        $this->assertSame(NotGiven::ByProvider, $account->pictureUrl);
    }

    /**
     * @param array<mixed> $user
     */
    #[DataProvider('googleUsersWithoutAnEmail')]
    public function test_a_google_user_without_an_email_is_nobody(array $user): void
    {
        $account = ProviderAccount::fromGoogleUser($user);

        $this->assertInstanceOf(Failure::class, $account);
        $this->assertSame(LoginProviderError::NoEmail, $account->error);
    }

    public function test_a_discord_user_has_their_display_name_and_avatar(): void
    {
        $account = $this->account(ProviderAccount::fromDiscordUser([
            'id'            => '95',
            'username'      => 'someone1',
            'global_name'   => 'Someone',
            'avatar'        => 'abc',
            'email'         => 'me@example.com',
        ]));

        $this->assertSame('me@example.com', $account->email);
        $this->assertSame('Someone', $account->name);
        $this->assertSame('https://cdn.discordapp.com/avatars/95/abc.jpg', $account->pictureUrl);
    }

    public function test_a_discord_user_may_have_no_display_name_or_avatar(): void
    {
        $account = $this->account(ProviderAccount::fromDiscordUser(
            ['id' => '95', 'global_name' => null, 'avatar' => null, 'email' => 'me@example.com'],
        ));

        $this->assertSame(NotGiven::ByProvider, $account->name);
        $this->assertSame(NotGiven::ByProvider, $account->pictureUrl);
    }

    /**
     * @param array<mixed> $user
     */
    #[DataProvider('discordUsersNotNamed')]
    public function test_a_discord_user_without_an_id_or_email_is_nobody(array $user, LoginProviderError $loginProviderError): void
    {
        $account = ProviderAccount::fromDiscordUser($user);

        $this->assertInstanceOf(Failure::class, $account);
        $this->assertSame($loginProviderError, $account->error);
    }

    /**
     * @param Success<ProviderAccount>|Failure<LoginProviderError> $account
     */
    private function account(Success|Failure $account): ProviderAccount
    {
        return $account instanceof Success
            ? $account->value
            : self::fail($account->error->name);
    }
}
