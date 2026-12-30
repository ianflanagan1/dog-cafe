<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Commands;

use App\Console\Commands\CheckVendorDisabledFunctionsCommand;
use App\DisabledFunctions\ReviewedCall;
use App\DisabledFunctions\VendorCode;
use App\Framework\Console\CommandInterface;
use App\Framework\Support\Json;
use IanFlanagan\PhpFiles\DirectoryLister;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\FakeOutput;
use Tests\Fixtures\TemporaryDirectory;

final class CheckVendorDisabledFunctionsCommandTest extends TestCase
{
    private const string CALLS_EXEC = "<?php\n\nexec('ls');\n";

    private TemporaryDirectory $temporaryDirectory;

    private FakeOutput $fakeOutput;

    #[Override]
    protected function setUp(): void
    {
        $this->temporaryDirectory = TemporaryDirectory::create();
        $this->fakeOutput = new FakeOutput();
        $this->temporaryDirectory->write('php.ini', "[PHP]\ndisable_functions = exec, Link\n");
        $this->temporaryDirectory->write(
            file: 'composer/installed.json',
            contents: Json::of([
                'packages' => [
                    ['name' => 'acme/web', 'install-path' => '../acme/web', 'dist' => ['type' => 'zip']],
                    ['name' => 'acme/local', 'install-path' => '../acme/local', 'dist' => ['type' => 'path']],
                    ['name' => 'acme/testing', 'install-path' => '../acme/testing', 'dist' => ['type' => 'zip']],
                    ['name' => 'acme/only-requires', 'install-path' => null],
                ],
                'dev-package-names' => ['acme/testing'],
            ]),
        );
        $this->temporaryDirectory->write('acme/web/src/Web.php', "<?php\n\nstrlen('a');\n");
        $this->temporaryDirectory->write('acme/local/src/Local.php', "<?php\n");
        $this->temporaryDirectory->write('acme/testing/src/Testing.php', self::CALLS_EXEC);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->temporaryDirectory->delete();
    }

    public function test_packages_that_call_no_disabled_function_pass(): void
    {
        $this->assertSame(CommandInterface::SUCCESS, $this->check([]));
        $this->assertSame([], $this->fakeOutput->errors);
    }

    public function test_a_call_nobody_reviewed_fails_and_says_where_it_is(): void
    {
        $this->temporaryDirectory->write('acme/web/src/Web.php', self::CALLS_EXEC);

        $this->assertSame(CommandInterface::FAILURE, $this->check([]));
        $this->assertStringContainsString(
            "acme/web calls exec(), which production disables:\n    src/Web.php:3",
            $this->fakeOutput->errorText(),
        );
    }

    public function test_a_reviewed_call_passes_only_in_the_package_it_was_reviewed_in(): void
    {
        $this->temporaryDirectory->write('acme/web/src/Web.php', self::CALLS_EXEC);
        $this->assertSame(
            CommandInterface::SUCCESS,
            $this->check([ReviewedCall::of('acme/web', 'exec')]),
        );

        $this->temporaryDirectory->write('acme/local/src/Local.php', self::CALLS_EXEC);
        $this->assertSame(
            CommandInterface::FAILURE,
            $this->check([ReviewedCall::of('acme/web', 'exec')]),
        );
    }

    public function test_a_review_of_a_call_that_is_gone_fails(): void
    {
        $this->assertSame(
            CommandInterface::FAILURE,
            $this->check([ReviewedCall::of('acme/web', 'exec')]),
        );
        $this->assertStringContainsString('acme/web no longer calls exec()', $this->fakeOutput->errorText());
    }

    public function test_the_tests_of_a_package_linked_to_its_checkout_are_left_out_and_those_of_others_are_not(): void
    {
        $this->temporaryDirectory->write('acme/local/tests/LocalTest.php', self::CALLS_EXEC);
        $this->assertSame(CommandInterface::SUCCESS, $this->check([]));

        $this->temporaryDirectory->write('acme/web/tests/WebTest.php', self::CALLS_EXEC);
        $this->assertSame(CommandInterface::FAILURE, $this->check([]));
    }

    public function test_a_php_ini_that_disables_nothing_or_is_missing_is_refused(): void
    {
        $this->temporaryDirectory->write('php.ini', "[PHP]\nmemory_limit = 1G\n");

        $this->assertSame(CommandInterface::INVALID, $this->check([]));
        $this->assertSame(
            CommandInterface::INVALID,
            $this->command([])->run(
                args: ImmutableList::fromArray([$this->temporaryDirectory->path . '/none.ini']),
                output: $this->fakeOutput,
            ),
        );
        $this->assertSame(
            CommandInterface::INVALID,
            $this->command([])->run(ImmutableList::empty(), $this->fakeOutput),
        );
    }

    public function test_a_vendor_directory_whose_packages_are_unknown_is_an_error(): void
    {
        $this->temporaryDirectory->write('composer/installed.json', '[]');
        $this->expectException(RuntimeException::class);

        self::fail('It gave ' . $this->check([]));
    }

    /**
     * @param list<ReviewedCall> $reviewedCalls
     */
    private function check(array $reviewedCalls): int
    {
        return $this->command($reviewedCalls)->run(
            args: ImmutableList::fromArray([$this->temporaryDirectory->path . '/php.ini']),
            output: $this->fakeOutput,
        );
    }

    /**
     * @param list<ReviewedCall> $reviewedCalls
     */
    private function command(array $reviewedCalls): CheckVendorDisabledFunctionsCommand
    {
        return new CheckVendorDisabledFunctionsCommand(
            localFiles: new LocalFiles(),
            vendorCode: new VendorCode(
                localFiles: new LocalFiles(),
                directoryLister: new DirectoryLister(),
                directory: $this->temporaryDirectory->path,
            ),
            reviewedCalls: ImmutableList::fromArray($reviewedCalls),
        );
    }
}
