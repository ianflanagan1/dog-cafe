<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Console;

use App\Framework\Console\CommandInterface;
use App\Framework\Console\Console;
use App\Framework\Console\Output;
use Override;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fakes\FakeOutput;

final class ConsoleTest extends TestCase
{
    private FakeOutput $fakeOutput;

    #[Override]
    protected function setUp(): void
    {
        $this->fakeOutput = new FakeOutput();
    }

    public function test_no_command_lists_every_command_with_its_description(): void
    {
        $exitCode = $this->console()->run([]);

        $this->assertSame(CommandInterface::SUCCESS, $exitCode);
        $this->assertStringContainsString(
            '  echo     Write its arguments',
            implode("\n", $this->fakeOutput->lines),
        );
        $this->assertStringContainsString(
            '  explode  Throw',
            implode("\n", $this->fakeOutput->lines),
        );
        $this->assertStringContainsString(
            '  list     List the commands',
            implode("\n", $this->fakeOutput->lines),
        );
        $this->assertSame([], $this->fakeOutput->errors);
    }

    public function test_list_lists_the_commands(): void
    {
        $exitCode = $this->console()->run(['list']);

        $this->assertSame(CommandInterface::SUCCESS, $exitCode);
        $this->assertStringContainsString(
            '  echo     Write its arguments',
            implode("\n", $this->fakeOutput->lines),
        );
    }

    public function test_a_command_gets_the_arguments_after_its_name_and_its_exit_code_is_returned(): void
    {
        $exitCode = $this->console()->run(['echo', 'a', 'b']);

        $this->assertSame(CommandInterface::FAILURE, $exitCode);
        $this->assertSame(['a b'], $this->fakeOutput->lines);
    }

    public function test_an_unknown_command_is_reported_on_stderr_as_invalid(): void
    {
        $exitCode = $this->console()->run(['missing']);

        $this->assertSame(CommandInterface::INVALID, $exitCode);
        $this->assertSame([], $this->fakeOutput->lines);
        $this->assertStringContainsString(
            'Unknown command "missing"',
            implode("\n", $this->fakeOutput->errors),
        );
    }

    public function test_an_exception_from_a_command_is_reported_on_stderr_as_a_failure(): void
    {
        $exitCode = $this->console()->run(['explode']);

        $this->assertSame(CommandInterface::FAILURE, $exitCode);
        $this->assertStringStartsWith(
            RuntimeException::class . ': Boom' . PHP_EOL,
            implode("\n", $this->fakeOutput->errors),
        );
    }

    private function console(): Console
    {
        return new Console(
            commands: ['echo' => new EchoCommand(), 'explode' => new ExplodingCommand()],
            output: $this->fakeOutput,
        );
    }
}

/**
 * Returns FAILURE so a test can tell its exit code apart from Console's own SUCCESS
 */
final readonly class EchoCommand implements CommandInterface
{
    #[Override]
    public function description(): string
    {
        return 'Write its arguments';
    }

    #[Override]
    public function run(array $args, Output $output): int
    {
        $output->line(implode(' ', $args));
        return self::FAILURE;
    }
}

final readonly class ExplodingCommand implements CommandInterface
{
    #[Override]
    public function description(): string
    {
        return 'Throw';
    }

    #[Override]
    public function run(array $args, Output $output): int
    {
        throw new RuntimeException('Boom');
    }
}
