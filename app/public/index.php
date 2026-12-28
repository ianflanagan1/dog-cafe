<?php

declare(strict_types=1);

use App\App;
use App\Framework\Container\Container;

require __DIR__ . '/../vendor/autoload.php';

/** @var array<string, object|string> */
$instructions = require CONFIG_PATH . '/containerBindings.php';

$container = new Container($instructions);
new App($container)->run();
