<?php

declare(strict_types=1);

namespace App\DisabledFunctions;

use IanFlanagan\PhpFiles\DirectoryEntry;
use IanFlanagan\PhpFiles\DirectoryEntryKind;
use IanFlanagan\PhpFiles\DirectoryLister;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpResultType\Failure;
use IanFlanagan\PhpValueCollections\ImmutableList;
use RuntimeException;

/**
 * The packages in a vendor directory. Throws RuntimeException when it can't read one of their files.
 */
final readonly class VendorCode
{
    public function __construct(
        private LocalFiles $localFiles,
        private DirectoryLister $directoryLister,
        private string $directory,
    ) {
    }

    /**
     * The calls to the functions in the packages that production has. It reads one file at a time, since together they
     * would take too much memory.
     *
     * @param ImmutableList<string> $functions
     * @return ImmutableList<FunctionCall>
     */
    public function calls(ImmutableList $functions): ImmutableList
    {
        $vendorPackages = VendorPackages::inProduction($this->contents('composer/installed.json'));

        if ($vendorPackages->isEmpty()) {
            throw new RuntimeException("{$this->directory}/composer/installed.json lists no packages");
        }

        return $vendorPackages->flatMap(
            fn (VendorPackage $vendorPackage): ImmutableList => $this->phpFiles(
                vendorPackage: $vendorPackage,
                within: '',
            )->flatMap(
                fn (string $file): ImmutableList => FunctionCalls::in(
                    code: $this->contents("{$vendorPackage->name}/{$file}"),
                    package: $vendorPackage->name,
                    file: $file,
                    functions: $functions,
                ),
            ),
        );
    }

    /**
     * @param string $within The directory to look in, from the package's own: empty, or ending in a slash
     * @return ImmutableList<string> Each file's path from the package's directory
     */
    private function phpFiles(VendorPackage $vendorPackage, string $within): ImmutableList
    {
        $path = "{$this->directory}/{$vendorPackage->name}/{$within}";
        $result = $this->directoryLister->entries($path);

        if ($result instanceof Failure) {
            throw new RuntimeException("Can't list {$path}: {$result->error->name}");
        }

        return $result->value->flatMap(function (DirectoryEntry $directoryEntry) use ($vendorPackage, $within): ImmutableList {
            $path = $within . $directoryEntry->name;

            return match ($directoryEntry->kind) {
                DirectoryEntryKind::Directory => $vendorPackage->unshipped->some(
                    static fn (string $directory): bool => $directory === $path,
                )
                    ? ImmutableList::empty()
                    : $this->phpFiles($vendorPackage, "{$path}/"),
                DirectoryEntryKind::File => ImmutableList::fromArray(str_ends_with($path, '.php') ? [$path] : []),
                DirectoryEntryKind::SymbolicLink, DirectoryEntryKind::Other => ImmutableList::empty(),
            };
        });
    }

    private function contents(string $file): string
    {
        $result = $this->localFiles->read("{$this->directory}/{$file}");

        return $result instanceof Failure
            ? throw new RuntimeException("Can't read {$this->directory}/{$file}: {$result->error->name}")
            : $result->value;
    }
}
