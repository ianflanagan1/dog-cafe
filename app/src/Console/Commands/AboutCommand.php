<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Framework\Console\CommandInterface;
use App\Framework\Console\Output;
use App\Settings\Settings;
use Override;

/**
 * Shows what this app is running with, e.g. to check which environment and php.ini files a container uses
 */
final readonly class AboutCommand implements CommandInterface
{
    public function __construct(private Settings $settings)
    {
    }

    #[Override]
    public function description(): string
    {
        return 'Show the environment, PHP version and php.ini files this app runs with';
    }

    #[Override]
    public function run(array $args, Output $output): int
    {
        if ($args !== []) {
            $output->error('about takes no arguments');
            return self::INVALID;
        }

        $iniFile = php_ini_loaded_file();
        $scannedIniFiles = php_ini_scanned_files();

        $output->line('Environment:  ' . $this->settings->environment);
        $output->line('URL:          ' . $this->settings->url);
        $output->line('PHP:          ' . PHP_VERSION);
        $output->line('php.ini:      ' . ($iniFile === false ? '(none)' : $iniFile));
        $output->line(
            'Other ini:    ' . ($scannedIniFiles === false ? '(none)' : str_replace(
                search: ",\n",
                replace: ', ',
                subject: trim($scannedIniFiles),
            )),
        );

        return self::SUCCESS;
    }
}
