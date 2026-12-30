<?php

declare(strict_types=1);

namespace App\Framework\Console;

use IanFlanagan\PhpValueCollections\ImmutableList;

/**
 * One command that bin/console.php can run, which gives it its name
 */
interface CommandInterface
{
    public const int SUCCESS = 0;

    public const int FAILURE = 1;

    /** The command line was wrong: an unknown command, or arguments the command doesn't take */
    public const int INVALID = 2;

    /**
     * One line for `list`
     */
    public function description(): string;

    /**
     * @param ImmutableList<string> $args The arguments after the command's name
     * @return int The process exit code: SUCCESS, FAILURE or INVALID
     */
    public function run(ImmutableList $args, Output $output): int;
}
