<?php

declare(strict_types=1);

namespace Tests\Unit\DisabledFunctions;

use App\Console\Commands\CheckVendorDisabledFunctionsCommand;
use App\DisabledFunctions\ReviewedCalls;
use App\DisabledFunctions\VendorCode;
use App\Framework\Console\CommandInterface;
use IanFlanagan\PhpFiles\DirectoryLister;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpValueCollections\ImmutableList;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeOutput;

final class ReviewedCallsTest extends TestCase
{
    public function test_they_are_exactly_the_disabled_functions_that_the_installed_packages_call(): void
    {
        $fakeOutput = new FakeOutput();
        $checkVendorDisabledFunctionsCommand = new CheckVendorDisabledFunctionsCommand(
            localFiles: new LocalFiles(),
            vendorCode: new VendorCode(
                localFiles: new LocalFiles(),
                directoryLister: new DirectoryLister(),
                directory: __DIR__ . '/../../../vendor',
            ),
            reviewedCalls: ReviewedCalls::all(),
        );

        $exitCode = $checkVendorDisabledFunctionsCommand->run(
            args: ImmutableList::fromArray([__DIR__ . '/../../../../deploy/php/php.ini']),
            output: $fakeOutput,
        );

        $this->assertSame([], $fakeOutput->errors);
        $this->assertSame(CommandInterface::SUCCESS, $exitCode);
    }
}
