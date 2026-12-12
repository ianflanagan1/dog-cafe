<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

// Formats everything but tests/, which php-cs-fixer-test.php formats with a few rules relaxed
return new Config()
    ->setFinder(
        Finder::create()
            ->in(__DIR__)
            ->exclude(['storage', 'tests']),
    )
    ->setParallelConfig(ParallelConfigFactory::detect())
    // declare_strict_types, get_class_to_class_keyword and modernize_types_casting are risky
    ->setRiskyAllowed(true)
    ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache')
    ->setRules([
        '@PSR12' => true,
        'no_unused_imports' => true,
        'declare_strict_types' => true,
        'protected_to_private' => true,
        'ordered_imports' => [
            'sort_algorithm' => 'alpha',
            'imports_order' => ['const', 'class', 'function'],
        ],
        'nullable_type_declaration_for_default_null_value' => true,
        'single_quote' => true,
        'new_expression_parentheses' => true,
        'get_class_to_class_keyword' => true,
        'modernize_types_casting' => true,
        'phpdoc_var_without_name' => true,
        'ordered_class_elements' => [
            'order' => [
                'use_trait',
                'case',
                'constant',
                'constant_public',
                'constant_protected',
                'constant_private',
                'property_public',
                'property_protected',
                'property_private',
                'construct',
                'destruct',
                'magic',
                'phpunit',
                'method_abstract',
                'method_public',
                'method_protected',
                'method_private',
            ],
        ],
        // Matches rector.php's withImportNames()
        'global_namespace_import' => [
            'import_classes' => true,
            'import_constants' => false,
            'import_functions' => false,
        ],
        'fully_qualified_strict_types' => [
            'import_symbols' => true,
        ],
    ]);
