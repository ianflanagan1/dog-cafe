<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Framework\Console\CommandInterface;
use App\Framework\Console\Output;
use App\Settings\Settings;
use IanFlanagan\PhpValueCollections\ImmutableList;
use Override;

/**
 * Shows what this app is running with, e.g. to check which environment a container uses. `php --ini` shows its php.ini files
 */
final readonly class AboutCommand implements CommandInterface
{
    public function __construct(private Settings $settings)
    {
    }

    #[Override]
    public function description(): string
    {
        return 'Show the environment, address and PHP version this app runs with';
    }

    #[Override]
    public function run(ImmutableList $args, Output $output): int
    {
        if (!$args->isEmpty()) {
            $output->error('about takes no arguments');
            return self::INVALID;
        }

        $output->line('Environment:  ' . $this->settings->environment);
        $output->line('URL:          ' . $this->settings->url);
        $output->line('PHP:          ' . PHP_VERSION);

        return self::SUCCESS;
    }
}
