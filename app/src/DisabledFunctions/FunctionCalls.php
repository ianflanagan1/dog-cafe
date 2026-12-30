<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpValueCollections\ImmutableList;
use PhpToken;

/**
 * Finds calls to PHP's own functions in code. Static only: it misses one through a name in a variable or a string, such
 * as call_user_func('exec').
 */
final readonly class FunctionCalls
{
    private function __construct()
    {
    }

    /**
     * The calls in a file's code to the functions, which are named in lower case.
     *
     * @param ImmutableList<string> $functions
     * @return ImmutableList<FunctionCall>
     */
    public static function in(string $code, string $package, string $file, ImmutableList $functions): ImmutableList
    {
        $tokens = array_values(PhpToken::tokenize($code));
        $calls = [];

        foreach ($tokens as $i => $token) {
            $name = strtolower(ltrim($token->text, '\\'));

            if ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED]) && in_array(
                needle: $name,
                haystack: $functions->items,
                strict: true,
            ) && self::isCall($tokens, $i)) {
                $calls[] = FunctionCall::of(
                    package: $package,
                    function: $name,
                    file: $file,
                    line: $token->line,
                );
            }
        }

        return ImmutableList::fromArray($calls);
    }

    /**
     * True for `name(` and `\name(`, false for methods, declarations, `new name(` and constants.
     *
     * @param list<PhpToken> $tokens
     */
    private static function isCall(array $tokens, int $index): bool
    {
        $before = self::nearest(
            tokens: $tokens,
            index: $index,
            step: -1,
        );

        return self::nearest(
            tokens: $tokens,
            index: $index,
            step: 1,
        )?->text === '(' && $before?->is(
            [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST],
        ) !== true;
    }

    /**
     * The nearest token in that direction that isn't space or a comment. Null when there is none.
     *
     * @param list<PhpToken> $tokens
     * @param -1|1 $step
     */
    private static function nearest(array $tokens, int $index, int $step): ?PhpToken
    {
        $position = $index + $step;

        while (($tokens[$position] ?? null)?->isIgnorable() === true) {
            $position += $step;
        }

        return $tokens[$position] ?? null;
    }
}
