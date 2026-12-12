<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

/** @var Config $config */
$config = require __DIR__ . '/php-cs-fixer.php';

// php-cs-fixer.php's rules, relaxed for tests/
return $config
    ->setFinder(
        Finder::create()
            ->in(__DIR__ . '/tests'),
    )
    ->setCacheFile(__DIR__ . '/.php-cs-fixer-test.cache')
    ->setRules([
        ...$config->getRules(),
        'no_spaces_around_offset' => false,
        'ordered_class_elements' => false,
    ]);
