#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Console\Commands\AboutCommand;
use App\Framework\Console\Console;
use App\Framework\Console\StandardStreams;
use App\Settings\EnvironmentSettings;
use IanFlanagan\PhpConsole\Console as StandardConsole;
use IanFlanagan\PhpEnvironment\Environment;
use IanFlanagan\PhpValueCollections\ImmutableList;

require __DIR__ . '/../vendor/autoload.php';

$console = new Console(
    commands: ['about' => new AboutCommand(new EnvironmentSettings(new Environment())->read())],
    output: new StandardStreams(new StandardConsole()),
);

// Only the command line sets $argv, since deploy/php/php.ini turns register_argc_argv off for the web. No web server
// serves bin/, but if one is ever misconfigured to, this stops it
$arguments = $argv ?? throw new RuntimeException('This runs only on the command line');

// One of the app's two exits (phpstan.neon): the shell sees the command's exit code
exit($console->run(ImmutableList::fromArray($arguments)->drop(1)));
