#!/usr/bin/env php
<?php

declare(strict_types=1);

// Usage: php bin/check-vendor-disabled-functions.php path/to/production/php.ini
// Composer runs it on the host after an install or an update, with deploy/php/php.ini, and so does the production image's
// build. It is apart from bin/console.php because neither has the app's settings

use App\Console\Commands\CheckVendorDisabledFunctionsCommand;
use App\DisabledFunctions\ReviewedCalls;
use App\DisabledFunctions\VendorCode;
use App\Framework\Console\Console;
use App\Framework\Console\StandardStreams;
use IanFlanagan\PhpConsole\Console as StandardConsole;
use IanFlanagan\PhpFiles\DirectoryLister;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpValueCollections\ImmutableList;

require __DIR__ . '/../vendor/autoload.php';

$console = new Console(
    commands: ['check' => new CheckVendorDisabledFunctionsCommand(
        localFiles: new LocalFiles(),
        vendorCode: new VendorCode(
            localFiles: new LocalFiles(),
            directoryLister: new DirectoryLister(),
            directory: __DIR__ . '/../vendor',
        ),
        reviewedCalls: ReviewedCalls::all(),
    )],
    output: new StandardStreams(new StandardConsole()),
);

// Only the command line sets $argv, since deploy/php/php.ini turns register_argc_argv off for the web
$arguments = $argv ?? throw new RuntimeException('This runs only on the command line');

// One of the app's exits (phpstan.neon): Composer and the image's build see the check's exit code
exit($console->run(ImmutableList::fromArray(['check'])->concat(ImmutableList::fromArray($arguments)->drop(1))));
