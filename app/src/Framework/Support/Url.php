<?php

declare(strict_types=1);

namespace App\Framework\Support;

use InvalidArgumentException;

/**
 * An address that is safe to link to or load from: an http(s) one, or an absolute path on this site.
 *
 * Escaping doesn't make an address safe, since `javascript:` has nothing to escape and runs when it's clicked.
 */
final readonly class Url
{
    private const string WEB_ADDRESS = '~\Ahttps?://[^/\\\\?#\x00-\x20]~i';

    // Browsers read `//host` and `/\host` as another site, and ignore tabs and newlines between the two characters
    private const string LOCAL_PATH = '~\A/(?![/\\\\\x00-\x20])~';

    private const string CONTROL_CHARACTER = '~[\x00-\x1F\x7F]~';

    /**
     * @param non-empty-string $address
     */
    private function __construct(public string $address)
    {
    }

    /**
     * An address this program built: an http(s) one, or an absolute path on this site.
     *
     * Throws InvalidArgumentException when it is neither.
     */
    public static function from(string $address): self
    {
        if ($address === '' || (preg_match(self::WEB_ADDRESS, $address) !== 1 && preg_match(self::LOCAL_PATH, $address) !== 1)) {
            throw new InvalidArgumentException('Neither an http(s) address nor an absolute path: ' . $address);
        }

        return new self($address);
    }

    /**
     * An http(s) address from outside, or null when the text isn't one.
     */
    public static function webAddress(string $text): ?self
    {
        return $text !== '' && preg_match(self::WEB_ADDRESS, $text) === 1
            ? new self($text)
            : null;
    }

    /**
     * An absolute path on this site from outside, with its query string if it has one, or null when the text isn't one
     * or holds a control character.
     *
     * The text is checked as it is, so decode it before, never after.
     */
    public static function localPath(string $text): ?self
    {
        return $text !== '' && preg_match(self::LOCAL_PATH, $text) === 1 && preg_match(self::CONTROL_CHARACTER, $text) === 0
            ? new self($text)
            : null;
    }
}
