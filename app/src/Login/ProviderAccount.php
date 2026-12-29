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
     * The account in Google's answer about a user. Fails when it has no email address.
     *
     * @param array<mixed> $user
     * @return Success<self>|Failure<LoginProviderError>
     */
    public static function fromGoogleUser(array $user): Success|Failure
    {
        return self::of(
            email: self::text($user, 'email'),
            name: self::text($user, 'name'),
            pictureUrl: self::text($user, 'picture'),
        );
    }

    /**
     * The account in Discord's answer about a user, https://discord.com/developers/docs/resources/user#user-object. Fails
     * when it has no id or email address.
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
            email: self::text($user, 'email'),
            name: self::text($user, 'global_name'),
            pictureUrl: $avatar === NotGiven::ByProvider
                ? NotGiven::ByProvider
                : self::DISCORD_AVATAR_URL_BASE . $id . '/' . $avatar . '.jpg',
        );
    }

    /**
     * @param non-empty-string|NotGiven $email
     * @param non-empty-string|NotGiven $name
     * @param non-empty-string|NotGiven $pictureUrl
     * @return Success<self>|Failure<LoginProviderError>
     */
    private static function of(string|NotGiven $email, string|NotGiven $name, string|NotGiven $pictureUrl): Success|Failure
    {
        return $email === NotGiven::ByProvider
            ? Failure::of(LoginProviderError::NoEmail)
            : Success::of(new self($email, $name, $pictureUrl));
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
