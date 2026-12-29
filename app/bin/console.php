#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Console\Commands\AboutCommand;
use App\Framework\Console\Console;
use App\Framework\Console\StandardStreams;
use App\Settings\EnvironmentSettings;
use IanFlanagan\PhpConsole\Console as StandardConsole;
use IanFlanagan\PhpEnvironment\Environment;

// No web server serves bin/, only public/. In case one is ever misconfigured to
if (PHP_SAPI !== 'cli') {
    throw new RuntimeException('This runs only on the command line');
}

require __DIR__ . '/../vendor/autoload.php';

$console = new Console(
    commands: ['about' => new AboutCommand(new EnvironmentSettings(new Environment())->read())],
    output: new StandardStreams(new StandardConsole()),
);

// One of the app's two exits (phpstan.neon): the shell sees the command's exit code.
// The CLI always sets $argv, whatever register_argc_argv says; PHPStan can't know this file only runs there
exit($console->run(array_slice(
    array: $argv ?? [],
    offset: 1,
    preserve_keys: false,
)));
