<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use FilesystemIterator;
use IanFlanagan\PhpProcesses\ProcessRunner;
use IanFlanagan\PhpResultType\Failure;
use LogicException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * A directory of a test's own, which the test deletes.
 */
final readonly class TemporaryDirectory
{
    /**
     * @param non-empty-string $path
     */
    private function __construct(public string $path)
    {
    }

    public static function create(): self
    {
        $path = sys_get_temp_dir() . '/dog-cafe-test-' . bin2hex(random_bytes(8));

        return mkdir($path)
            ? new self($path)
            : throw new LogicException("Can't make {$path}");
    }

    public function write(string $file, string $contents): void
    {
        $path = "{$this->path}/{$file}";
        $directory = dirname($path);

        if (!is_dir($directory) && !mkdir(
            directory: $directory,
            permissions: 0o777,
            recursive: true,
        )) {
            throw new LogicException("Can't make {$directory}");
        }

        if (file_put_contents($path, $contents) !== strlen($contents)) {
            throw new LogicException("Can't write {$path}");
        }
    }

    /**
     * Makes a named pipe, which is neither a file nor a directory, in a directory that is there.
     */
    public function makePipe(string $name): void
    {
        $result = new ProcessRunner()->run(
            program: 'mkfifo',
            arguments: [$name],
            workingDirectory: $this->path,
            input: '',
            timeoutMilliseconds: 5_000,
        );

        if ($result instanceof Failure || $result->value->exitCode !== 0) {
            throw new LogicException("Can't make {$this->path}/{$name}");
        }
    }

    /**
     * What the file holds. Null when there is none.
     */
    public function read(string $file): ?string
    {
        $path = "{$this->path}/{$file}";
        $contents = is_file($path) ? file_get_contents($path) : false;

        return $contents === false ? null : $contents;
    }

    public function delete(): void
    {
        $files = new RecursiveIteratorIterator(
            iterator: new RecursiveDirectoryIterator($this->path, FilesystemIterator::SKIP_DOTS),
            mode: RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            if ($file instanceof SplFileInfo && !($file->isDir() ? rmdir($file->getPathname()) : unlink(
                $file->getPathname(),
            ))) {
                throw new LogicException("Can't delete {$file->getPathname()}");
            }
        }

        if (!rmdir($this->path)) {
            throw new LogicException("Can't delete {$this->path}");
        }
    }
}
