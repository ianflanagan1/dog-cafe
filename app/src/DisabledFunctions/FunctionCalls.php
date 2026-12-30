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
        $calls = [];
        $before = null;
        $call = null;

        foreach (PhpToken::tokenize($code) as $token) {
            if ($token->isIgnorable()) {
                continue;
            }

            if ($call instanceof FunctionCall && $token->text === '(') {
                $calls[] = $call;
            }

            $name = strtolower(ltrim($token->text, '\\'));
            $call = self::canBeCalled($token, $before) && $functions->some(
                static fn (string $function): bool => $function === $name,
            )
                ? FunctionCall::of(
                    package: $package,
                    function: $name,
                    file: $file,
                    line: $token->line,
                )
                : null;
            $before = $token;
        }

        return ImmutableList::fromArray($calls);
    }

    /**
     * Whether a bracket after the token would make a call to a function: true for `name` and `\name`, false for the name
     * of a method, of a class after `new`, and in a declaration.
     *
     * @param ?PhpToken $before The one before it that isn't space or a comment
     */
    private static function canBeCalled(PhpToken $token, ?PhpToken $before): bool
    {
        return $token->is([T_STRING, T_NAME_FULLY_QUALIFIED]) && $before?->is(
            [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST],
        ) !== true;
    }
}
