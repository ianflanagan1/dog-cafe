<?php

declare(strict_types=1);

namespace PhpStanRules\HtmlTemplates;

use App\Framework\View\Html;

/**
 * A template's placeholders, each with its position, found by reading the HTML the way a browser does.
 */
final readonly class Template
{
    // An attribute of a tag, up to its value: ` name`, ` name=`, ` name="` or ` name='`
    private const string ATTRIBUTE = '~\G([^\s=>/"\'{][^\s=>/]*)(?:\s*=\s*(["\']?))?~';

    // A template that starts with an attribute is a piece of a tag, such as ` class="{class}"`
    private const string STARTS_IN_TAG = '~\A(?:\s*[a-z][\w:.@-]*\s*=\s*["\']|\s+[a-z][\w:.@-]*=\{)~i';

    private const array ADDRESS_ATTRIBUTES = ['action', 'data', 'formaction', 'href', 'poster', 'src', 'xlink:href'];

    // What an address can start with so that a value after it changes neither the scheme nor the site
    private const string FIXED_ADDRESS_START = '~\A\s*(?:https?://[^/\\\\?#\s]+[/?#]|/[^/\\\\\s]|[?#]|[\w.-]+/|mailto:|tel:)~i';

    /**
     * @param list<Placeholder> $placeholders
     * @param bool $isWhole False when it ends in a different place from where it began, such as inside a quoted attribute
     */
    private function __construct(public array $placeholders, public bool $isWhole)
    {
    }

    public static function parse(string $html): self
    {
        $startsInTag = preg_match(self::STARTS_IN_TAG, $html) === 1;
        $placeholders = [];
        $offset = 0;
        $isWhole = !$startsInTag;

        if ($startsInTag) {
            [$placeholders, $offset, $isClosed] = self::attributes($html, 0);
            $isWhole = !$isClosed && $offset === strlen($html);
        }

        while ($offset < strlen($html)) {
            // A `<` that opens no comment or tag is text
            if (preg_match('~<(?:(!--)|[a-z!/?{])~i', $html, $match, PREG_OFFSET_CAPTURE, $offset) !== 1) {
                return new self([...$placeholders, ...self::within(substr($html, $offset), Position::Text)], $isWhole);
            }

            $start = $match[0][1];
            $placeholders = [...$placeholders, ...self::within(substr($html, $offset, $start - $offset), Position::Text)];

            if (isset($match[1])) {
                $end = strpos($html, '-->', $start + 4);
                $comment = $end === false ? substr($html, $start) : substr($html, $start, $end - $start);
                $placeholders = [...$placeholders, ...self::within($comment, Position::Text)];

                if ($end === false) {
                    return new self($placeholders, isWhole: false);
                }

                $offset = $end + 3;

                continue;
            }

            preg_match('~\G</?((?:[^\s>/{]|\{)*)~', $html, $tag, 0, $start);
            $name = strtolower($tag[1] ?? '');
            $opening = $tag[0] ?? '<';
            [$found, $offset, $isClosed] = self::attributes($html, $start + strlen($opening));
            $placeholders = [...$placeholders, ...self::within($opening, Position::Tag), ...$found];

            if (!$isClosed) {
                return new self($placeholders, isWhole: false);
            }

            if (!in_array($name, ['script', 'style'], strict: true) || str_starts_with($opening, '</')) {
                continue;
            }

            $end = stripos($html, '</' . $name, $offset);
            $code = $end === false ? substr($html, $offset) : substr($html, $offset, $end - $offset);
            $placeholders = [...$placeholders, ...self::within($code, Position::ScriptOrStyle)];

            if ($end === false) {
                return new self($placeholders, isWhole: false);
            }

            $offset = $end;
        }

        return new self($placeholders, $isWhole);
    }

    /**
     * Reads a tag from after its name.
     *
     * @return array{list<Placeholder>, int, bool} What it found, where it stopped, and whether it reached the tag's `>`
     */
    private static function attributes(string $html, int $offset): array
    {
        $placeholders = [];

        while ($offset < strlen($html)) {
            if ($html[$offset] === '>') {
                return [$placeholders, $offset + 1, true];
            }

            if (preg_match(self::ATTRIBUTE, $html, $match, 0, $offset) !== 1) {
                // Whitespace, a `/`, or a placeholder that stands for a whole attribute
                $length = max(1, strcspn($html, " \t\r\n/>}", $offset));
                $length += ($html[$offset + $length] ?? '') === '}' ? 1 : 0;
                $placeholders = [...$placeholders, ...self::within(substr($html, $offset, $length), Position::Tag)];
                $offset += $length;

                continue;
            }

            $placeholders = [...$placeholders, ...self::within($match[1], Position::Tag)];
            $offset += strlen($match[0]);
            $quote = $match[2] ?? null;

            if ($quote === null) {
                continue;
            }

            if ($quote === '') {
                $length = strcspn($html, " \t\r\n>", $offset);
                $placeholders = [...$placeholders, ...self::within(substr($html, $offset, $length), Position::UnquotedAttribute)];
                $offset += $length;

                continue;
            }

            $end = strpos($html, $quote, $offset);
            $value = $end === false ? substr($html, $offset) : substr($html, $offset, $end - $offset);
            $placeholders = [...$placeholders, ...self::withinQuotes(strtolower($match[1]), $value)];

            if ($end === false) {
                return [$placeholders, strlen($html), false];
            }

            $offset = $end + 1;
        }

        return [$placeholders, $offset, false];
    }

    /**
     * @return list<Placeholder>
     */
    private static function withinQuotes(string $attribute, string $value): array
    {
        if (str_starts_with($attribute, 'on') || in_array($attribute, ['style', 'srcdoc'], strict: true)) {
            return self::within($value, Position::CodeAttribute);
        }

        $placeholders = self::within($value, Position::QuotedAttribute);

        if (
            $placeholders === []
            || !in_array($attribute, self::ADDRESS_ATTRIBUTES, strict: true)
            || preg_match(self::FIXED_ADDRESS_START, explode('{' . $placeholders[0]->name . '}', $value)[0]) === 1
        ) {
            return $placeholders;
        }

        return [new Placeholder($placeholders[0]->name, Position::AddressStart), ...array_slice($placeholders, 1)];
    }

    /**
     * @return list<Placeholder>
     */
    private static function within(string $html, Position $position): array
    {
        preg_match_all(Html::PLACEHOLDER, $html, $matches);

        return array_map(static fn (string $name): Placeholder => new Placeholder($name, $position), $matches[1]);
    }
}
