<?php

declare(strict_types=1);

use App\App;
use App\Framework\Container\Container;
use IanFlanagan\PhpHttpServer\WebExchange;

require __DIR__ . '/../vendor/autoload.php';

/** @var array<string, object|string> */
$instructions = require CONFIG_PATH . '/containerBindings.php';

$app = new App(new Container($instructions));
$webExchange = new WebExchange();
$webExchange->send($app->respond($webExchange->receive()));
