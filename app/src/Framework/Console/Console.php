<?php

declare(strict_types=1);

namespace App\Framework\Console;

use IanFlanagan\PhpValueCollections\ImmutableList;
use Throwable;

/**
 * Runs one command from the command line and returns its exit code. The command line's counterpart to App, and like it the
 * catch-all for what is thrown
 */
final readonly class Console
{
    /**
     * @param array<non-empty-string, CommandInterface> $commands By the name they're run with
     */
    public function __construct(
        private array $commands,
        private Output $output,
    ) {
    }

    /**
     * @param ImmutableList<string> $args The command line after the script name: a command's name, then its arguments.
     *                           No name runs `list`
     * @return int The process exit code
     */
    public function run(ImmutableList $args): int
    {
        $name = $args->first() ?? 'list';

        if ($name === 'list') {
            $this->list();
            return CommandInterface::SUCCESS;
        }

        if (!isset($this->commands[$name])) {
            $this->output->error("Unknown command \"{$name}\". Run `list` to see the commands.");
            return CommandInterface::INVALID;
        }

        try {
            return $this->commands[$name]->run($args->drop(1), $this->output);
        } catch (Throwable $throwable) {
            $this->output->error(
                $throwable::class . ': ' . $throwable->getMessage() . PHP_EOL . $throwable->getTraceAsString(),
            );
            return CommandInterface::FAILURE;
        }
    }

    private function list(): void
    {
        $names = ImmutableList::fromArray(['list', ...array_keys($this->commands)])
            ->sortBy(static fn (string $name): string => $name);
        $width = $names->fold(
            seed: 0,
            step: static fn (int $widest, string $name): int => max($widest, strlen($name)),
        );

        $this->output->line('Usage: php bin/console.php <command> [arguments]');
        $this->output->line('');
        $this->output->line('Commands:');

        foreach ($names->items as $item) {
            $this->output->line('  ' . str_pad(
                string: $item,
                length: $width,
                pad_type: STR_PAD_RIGHT,
            ) . '  ' . $this->description($item));
        }
    }

    private function description(string $name): string
    {
        return isset($this->commands[$name])
            ? $this->commands[$name]->description()
            : 'List the commands';
    }
}
