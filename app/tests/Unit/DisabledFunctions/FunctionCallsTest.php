<?php

declare(strict_types=1);

namespace Tests\Unit\DisabledFunctions;

use App\DisabledFunctions\FunctionCall;
use App\DisabledFunctions\FunctionCalls;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FunctionCallsTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function calls(): Iterator
    {
        yield 'a plain call' => ["exec('ls');"];
        yield 'a call in the global namespace' => ["\\exec('ls');"];
        yield 'a call in capitals' => ["EXEC('ls');"];
        yield 'a call with space and a comment before its arguments' => ["exec /* now */ ('ls');"];
    }

    /**
     * @return Iterator<non-empty-string, array{string}>
     */
    public static function notCalls(): Iterator
    {
        yield 'a method' => ["\$pdo->exec('ls');"];
        yield 'a method of what may be null' => ["\$pdo?->exec('ls');"];
        yield 'a static method' => ["Shell::exec('ls');"];
        yield 'a declaration' => ['class Shell { function exec() {} }'];
        yield 'a class of that name' => ['new exec();'];
        yield 'the last word of a file' => ['exec'];
        yield 'a constant' => ['echo exec;'];
        yield 'a function of a namespace' => ["Shell\\exec('ls');"];
        yield 'text' => ["echo \"exec('ls')\";"];
        yield 'another function' => ["shell_exec('ls');"];
    }

    #[DataProvider('calls')]
    public function test_a_call_is_found_with_its_line(string $code): void
    {
        $this->assertSame(
            ['acme/web exec src/Web.php:3'],
            $this->callsIn($code)->map(
                static fn (FunctionCall $functionCall): string => "{$functionCall->package} {$functionCall->function} {$functionCall->file}:{$functionCall->line}",
            )->items,
        );
    }

    #[DataProvider('notCalls')]
    public function test_the_name_elsewhere_is_no_call(string $code): void
    {
        $this->assertSame([], $this->callsIn($code)->items);
    }

    /**
     * @return ImmutableList<FunctionCall>
     */
    private function callsIn(string $code): ImmutableList
    {
        return FunctionCalls::in(
            code: "<?php\n\n{$code}",
            package: 'acme/web',
            file: 'src/Web.php',
            functions: ImmutableList::fromArray(['exec']),
        );
    }
}
