<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodParameterRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPublicMethodParameterRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\AddSeeTestAnnotationRector;

// Run Rector before Pint: Rector rewrites code, then Pint (pint.json, pint-test.json) owns the formatting
return RectorConfig::configure()
    // COUPLED:static-analysis-paths. = phpstan.neon parameters.paths = Taskfile.yaml lint-file LINTED_DIRECTORIES
    ->withPaths([
        __DIR__ . '/bin',
        __DIR__ . '/src',
        __DIR__ . '/config',
        __DIR__ . '/public',
        __DIR__ . '/scripts',
        __DIR__ . '/tests',
    ])
    ->withRootFiles()
    // The target version comes from composer.json's require.php
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        privatization: true,
        naming: true,
        namedArgs: true,
        instanceOf: true,
        if: true,
        earlyReturn: true,
        rectorPreset: true,
        phpunitCodeQuality: true,
        phpunitNarrowAsserts: true,
        phpunitMockToStub: true,
    )
    ->withComposerBased(phpunit: true)
    ->withAttributesSets(phpunit: true)
    // Every class here is final unless designed for extension, so Rector may narrow visibility and types as if it were
    ->withTreatClassesAsFinal(true)
    // Matches pint.json's global_namespace_import and fully_qualified_strict_types
    ->withImportNames(importNames: true, importDocBlockNames: true, importShortClasses: true, removeUnusedImports: true)
    ->withSkip([
        // Adds a @see tag pointing each class at its test: Rector's own convention, not this project's
        AddSeeTestAnnotationRector::class,
        // Rector can't see #[Get]/#[Post]/... routing or reflection, so it would delete route parameters and the
        // fixtures tests reflect on (the same blind spot phpstan.neon ignores shipmonk.deadMethod for)
        RemoveEmptyClassMethodRector::class => [__DIR__ . '/tests'],
        RemoveUnusedPublicMethodParameterRector::class => [__DIR__ . '/src/Http/Controllers', __DIR__ . '/tests'],
        // renderComponent()'s $p looks unused, but the template it includes reads it
        RemoveUnusedPrivateMethodParameterRector::class => [__DIR__ . '/src/Framework/View/ViewRenderer.php'],
    ]);
