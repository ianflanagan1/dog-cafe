<?php

declare(strict_types=1);

namespace App\Login;

use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpResultType\Success;
use IanFlanagan\PhpResultType\Value;

/**
 * What a login provider says of the person logging in.
 */
final readonly class ProviderAccount implements Value
{
    private const string DISCORD_AVATAR_URL_BASE = 'https://cdn.discordapp.com/avatars/';

    /**
     * @param non-empty-string $email
     * @param non-empty-string|NotGiven $name
     * @param non-empty-string|NotGiven $pictureUrl
     */
    private function __construct(
        public string $email,
        public string|NotGiven $name,
        public string|NotGiven $pictureUrl,
    ) {
    }

    /**
     * The account in Google's answer about a user. Fails when it has no email address that Google
     * has verified.
     *
     * @param array<mixed> $user
     * @return Success<self>|Failure<LoginProviderError>
     */
    public static function fromGoogleUser(array $user): Success|Failure
    {
        return self::of(
            user: $user,
            // Google's API description gives it a default of true
            verified: $user['verified_email'] ?? true,
            name: self::text($user, 'name'),
            pictureUrl: self::text($user, 'picture'),
        );
    }

    /**
     * The account in Discord's answer about a user, https://discord.com/developers/docs/resources/user#user-object. Fails
     * when it has no id, or no email address that Discord has verified.
     *
     * @param array<mixed> $user
     * @return Success<self>|Failure<LoginProviderError>
     */
    public static function fromDiscordUser(array $user): Success|Failure
    {
        $id = self::text($user, 'id');
        $avatar = self::text($user, 'avatar');

        if ($id === NotGiven::ByProvider) {
            return Failure::of(LoginProviderError::NoId);
        }

        return self::of(
            user: $user,
            verified: $user['verified'] ?? null,
            name: self::text($user, 'global_name'),
            pictureUrl: $avatar === NotGiven::ByProvider
                ? NotGiven::ByProvider
                : self::DISCORD_AVATAR_URL_BASE . $id . '/' . $avatar . '.jpg',
        );
    }

    /**
     * An email address that isn't verified may be someone else's, and whoever has a user's address is logged in as them.
     *
     * @param array<mixed> $user
     * @param mixed $verified What the provider says of whether it has verified the email address: true, if it has
     * @param non-empty-string|NotGiven $name
     * @param non-empty-string|NotGiven $pictureUrl
     * @return Success<self>|Failure<LoginProviderError>
     */
    private static function of(array $user, mixed $verified, string|NotGiven $name, string|NotGiven $pictureUrl): Success|Failure
    {
        $email = self::text($user, 'email');

        if ($email === NotGiven::ByProvider) {
            return Failure::of(LoginProviderError::NoEmail);
        }

        return $verified === true
            ? Success::of(new self(
                email: $email,
                name: $name,
                pictureUrl: $pictureUrl,
            ))
            : Failure::of(LoginProviderError::EmailNotVerified);
    }

    /**
     * The text in the field, or NotGiven when it holds none.
     *
     * @param array<mixed> $user
     * @return non-empty-string|NotGiven
     */
    private static function text(array $user, string $field): string|NotGiven
    {
        $value = $user[$field] ?? null;

        return is_string($value) && $value !== ''
            ? $value
            : NotGiven::ByProvider;
    }
}
