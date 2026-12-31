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
use Iterator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $this->temporaryDirectory->write('php.ini', "[PHP]\ndisable_functions = Exec, Link\n");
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

    /**
     * @return Iterator<non-empty-string, array{list<string>}>
     */
    public static function argumentsThatAreNotOnePath(): Iterator
    {
        yield 'none' => [[]];
        yield 'an empty one' => [['']];
        yield 'two' => [['php.ini', 'another.ini']];
    }

    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function listsOfNoPackages(): Iterator
    {
        yield 'no list' => ['[]'];
        yield 'packages that are not a list' => ['{"packages": {"a": {"name": "acme/web", "install-path": "../acme/web"}}}'];
    }

    public function test_packages_that_call_no_disabled_function_pass(): void
    {
        $this->assertSame(CommandInterface::SUCCESS, $this->check([]));
        $this->assertSame([], $this->fakeOutput->errors);
        $this->assertSame(
            ['Production packages call no disabled function beyond the 0 reviewed in ReviewedCalls'],
            $this->fakeOutput->lines,
        );
    }

    public function test_a_call_nobody_reviewed_fails_and_says_where_it_is(): void
    {
        $this->temporaryDirectory->write('acme/web/src/Web.php', self::CALLS_EXEC . "link('a', 'b');\nexec('ls');\n");

        $this->assertSame(CommandInterface::FAILURE, $this->check([]));
        $this->assertSame(
            <<<'TEXT'
                acme/web calls exec(), which production disables:
                    src/Web.php:3
                    src/Web.php:5
                acme/web calls link(), which production disables:
                    src/Web.php:4

                Each call either needs an entry in src/DisabledFunctions/ReviewedCalls.php saying why it can't run here,
                or the function must be re-enabled in deploy/php/php.ini.
                TEXT,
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

    public function test_the_development_files_of_a_package_linked_to_its_clone_are_left_out_and_those_of_others_are_not(): void
    {
        $this->temporaryDirectory->write('acme/local/tests/LocalTest.php', self::CALLS_EXEC);
        $this->temporaryDirectory->write('acme/local/cache/Cached.php', self::CALLS_EXEC);
        $this->temporaryDirectory->write('acme/local/vendor/acme/tool/Tool.php', self::CALLS_EXEC);
        $this->assertSame(CommandInterface::SUCCESS, $this->check([]));

        $this->temporaryDirectory->write('acme/web/tests/WebTest.php', self::CALLS_EXEC);
        $this->assertSame(CommandInterface::FAILURE, $this->check([]));
    }

    public function test_only_files_are_read(): void
    {
        $this->temporaryDirectory->makePipe('acme/web/src/Pipe.php');

        $this->assertSame(CommandInterface::SUCCESS, $this->check([]));
    }

    public function test_a_php_ini_that_disables_nothing_is_refused(): void
    {
        $this->temporaryDirectory->write('php.ini', "[PHP]\nmemory_limit = 1G\n");

        $this->assertSame(CommandInterface::INVALID, $this->check([]));
        $this->assertSame(
            ["{$this->temporaryDirectory->path}/php.ini has no disable_functions"],
            $this->fakeOutput->errors,
        );
    }

    public function test_a_php_ini_that_is_missing_is_refused(): void
    {
        $path = $this->temporaryDirectory->path . '/none.ini';

        $this->assertSame(
            CommandInterface::INVALID,
            $this->command([])->run(ImmutableList::fromArray([$path]), $this->fakeOutput),
        );
        $this->assertSame(["Can't read {$path}: Missing"], $this->fakeOutput->errors);
    }

    /**
     * @param list<string> $args
     */
    #[DataProvider('argumentsThatAreNotOnePath')]
    public function test_it_asks_for_one_path(array $args): void
    {
        $this->assertSame(
            CommandInterface::INVALID,
            $this->command([])->run(ImmutableList::fromArray($args), $this->fakeOutput),
        );
        $this->assertSame(["Give one argument, the path of production's php.ini"], $this->fakeOutput->errors);
    }

    #[DataProvider('listsOfNoPackages')]
    public function test_a_vendor_directory_whose_packages_are_unknown_is_an_error(string $installedJson): void
    {
        $this->temporaryDirectory->write('composer/installed.json', $installedJson);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('composer/installed.json lists no packages');

        self::fail('It gave ' . $this->check([]));
    }

    public function test_when_the_packages_for_development_are_unknown_every_package_is_checked(): void
    {
        $this->temporaryDirectory->write(
            file: 'composer/installed.json',
            contents: '{"packages": [{"name": "acme/testing", "install-path": "../acme/testing"}], "dev-package-names": {"a": "acme/testing"}}',
        );

        $this->assertSame(CommandInterface::FAILURE, $this->check([]));
    }

    public function test_a_vendor_directory_without_composers_list_is_an_error(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            "Can't read {$this->temporaryDirectory->path}/none/composer/installed.json: Missing",
        );

        self::fail(
            'It gave ' . self::commandFor(directory: $this->temporaryDirectory->path . '/none', reviewedCalls: [])->run(
                args: ImmutableList::fromArray([$this->temporaryDirectory->path . '/php.ini']),
                output: $this->fakeOutput,
            ),
        );
    }

    public function test_a_package_whose_files_are_missing_is_an_error(): void
    {
        $this->temporaryDirectory->write(
            file: 'composer/installed.json',
            contents: '{"packages": [{"name": "acme/gone", "install-path": "../acme/gone"}]}',
        );
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Can't list {$this->temporaryDirectory->path}/acme/gone/: Missing");

        self::fail('It gave ' . $this->check([]));
    }

    /**
     * @param list<ReviewedCall> $reviewedCalls
     */
    private static function commandFor(string $directory, array $reviewedCalls): CheckVendorDisabledFunctionsCommand
    {
        return new CheckVendorDisabledFunctionsCommand(
            localFiles: new LocalFiles(),
            vendorCode: new VendorCode(
                localFiles: new LocalFiles(),
                directoryLister: new DirectoryLister(),
                directory: $directory,
            ),
            reviewedCalls: ImmutableList::fromArray($reviewedCalls),
        );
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
        return self::commandFor($this->temporaryDirectory->path, $reviewedCalls);
    }
}
