<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\DisabledFunctions\DisabledFunctionNames;
use App\DisabledFunctions\Review;
use App\DisabledFunctions\ReviewedCall;
use App\DisabledFunctions\VendorCode;
use App\Framework\Console\CommandInterface;
use App\Framework\Console\Output;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;

/**
 * Fails when a production Composer package calls a function that production's php.ini disables, unless the call has been
 * reviewed.
 *
 * Such a call works in dev and tests, then throws "Call to undefined function" in production, so a new one must be
 * reviewed before it ships.
 */
final readonly class CheckVendorDisabledFunctionsCommand implements CommandInterface
{
    /**
     * @param ImmutableList<ReviewedCall> $reviewedCalls
     */
    public function __construct(
        private LocalFiles $localFiles,
        private VendorCode $vendorCode,
        private ImmutableList $reviewedCalls,
    ) {
    }

    #[Override]
    public function description(): string
    {
        return 'Check that production packages call no function that a php.ini disables, e.g. ../deploy/php/php.ini';
    }

    #[Override]
    public function run(ImmutableList $args, Output $output): int
    {
        $iniPath = $args->first() ?? '';

        if ($iniPath === '' || $args->size() > 1) {
            $output->error("Give one argument, the path of production's php.ini");
            return self::INVALID;
        }

        $result = $this->localFiles->read($iniPath);

        if ($result instanceof Failure) {
            $output->error("Can't read {$iniPath}: {$result->error->name}");
            return self::INVALID;
        }

        $functions = DisabledFunctionNames::in($result->value);

        if ($functions->isEmpty()) {
            $output->error("{$iniPath} has no disable_functions");
            return self::INVALID;
        }

        $problems = Review::problems($this->vendorCode->calls($functions), $this->reviewedCalls);

        if (!$problems->isEmpty()) {
            $output->error(
                ImmutableList::join($problems, "\n") . "\n\n"
                    . "Each call either needs an entry in src/DisabledFunctions/ReviewedCalls.php saying why it can't run here,\n"
                    . 'or the function must be re-enabled in deploy/php/php.ini.',
            );
            return self::FAILURE;
        }

        $output->line(
            "Production packages call no disabled function beyond the {$this->reviewedCalls->size()} reviewed in ReviewedCalls",
        );

        return self::SUCCESS;
    }
}
