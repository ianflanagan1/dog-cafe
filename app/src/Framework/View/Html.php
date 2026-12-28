<?php

declare(strict_types=1);

namespace App\Framework\View;

use App\Framework\Support\Url;
use InvalidArgumentException;

/**
 * Markup that is safe to send to a browser.
 *
 * The only ways to build one are a template written in the source code, whose values are escaped, and joining others.
 * PHPStan refuses a template with data already in it, as that is no `literal-string`.
 *
 * Escaping makes a value safe in text and in a quoted attribute, and nowhere else: not in an unquoted attribute, a script
 * or a style. A whole address in an attribute such as `href` is a Url, as escaping doesn't stop `javascript:`.
 */
final readonly class Html
{
    /**
     * A placeholder in a template, whose first group is its name.
     */
    private const string PLACEHOLDER = '/\{([a-zA-Z]+)\}/';

    private function __construct(public string $markup)
    {
    }

    /**
     * The template with each `{name}` replaced by its value, escaped unless it is already Html. Null leaves nothing.
     *
     * Throws InvalidArgumentException when the template's placeholders and the values' names differ.
     *
     * @param literal-string $template
     * @param array<non-empty-string, string|int|float|Url|self|null> $values
     */
    public static function fill(string $template, array $values): self
    {
        preg_match_all(self::PLACEHOLDER, $template, $matches);

        $names = array_keys($values);
        $mismatched = [...array_diff($matches[1], $names), ...array_diff($names, $matches[1])];

        if ($mismatched !== []) {
            throw new InvalidArgumentException('Placeholders without a value, or values without a placeholder: ' . implode(', ', $mismatched));
        }

        $replacements = [];

        foreach ($values as $name => $value) {
            $replacements['{' . $name . '}'] = match (true) {
                $value instanceof self => $value->markup,
                $value instanceof Url => self::escape($value->address),
                default => self::escape((string) $value),
            };
        }

        // One pass over the template, so a value that contains a placeholder is left as it is
        return new self(strtr($template, $replacements));
    }

    /**
     * @param list<self> $parts
     */
    public static function concat(array $parts): self
    {
        return new self(implode('', array_map(static fn (self $part): string => $part->markup, $parts)));
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
