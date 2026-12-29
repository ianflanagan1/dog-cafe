<?php

declare(strict_types=1);

use App\Settings\EnvironmentSettings;
use App\Wiring;
use IanFlanagan\PhpEnvironment\Environment;
use IanFlanagan\PhpHttpServer\WebExchange;

require __DIR__ . '/../vendor/autoload.php';

$settings = new EnvironmentSettings(new Environment())->read();
$app = new Wiring($settings)->app();
$webExchange = new WebExchange();
$webExchange->send($app->respond($webExchange->receive()));
