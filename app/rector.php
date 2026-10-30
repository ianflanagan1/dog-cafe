<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Attribute\ExplicitAttributeNamedArgsRector;
use Rector\CodingStyle\Rector\ArrowFunction\ArrowFunctionDelegatingCallToFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassConst\RemoveUnusedPrivateClassConstantRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodParameterRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPublicMethodParameterRector;
use Rector\DeadCode\Rector\Node\RemoveNonExistingVarAnnotationRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\AddSeeTestAnnotationRector;

return RectorConfig::configure()
    // COUPLED:static-analysis-paths. = phpstan.neon parameters.paths = Taskfile.yaml lint-file LINTED_DIRECTORIES
    ->withPaths([
        __DIR__ . '/bin',
        __DIR__ . '/config',
        __DIR__ . '/public',
        __DIR__ . '/resources/views',
        __DIR__ . '/scripts',
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withRootFiles()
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
    ->withTreatClassesAsFinal(isTreatClassesAsFinal: true)
    // Matches pint.json's global_namespace_import and fully_qualified_strict_types
    ->withImportNames(importNames: true, importDocBlockNames: true, importShortClasses: true, removeUnusedImports: true)
    ->withSkip([
        // Adds a @see tag pointing each class at its test: Rector's own convention, not this project's
        AddSeeTestAnnotationRector::class,
        // Tests reflect on these fixtures (routing attributes, autowiring) rather than call them, so their empty
        // methods and unused parameters are the point
        RemoveEmptyClassMethodRector::class => [__DIR__ . '/tests/Fixtures'],
        RemoveUnusedPublicMethodParameterRector::class => [__DIR__ . '/tests/Fixtures'],
        // PHPUnit's attributes are @no-named-arguments, which this rule ignores
        ExplicitAttributeNamedArgsRector::class => [__DIR__ . '/tests'],
        // Strips the nameless /** @var T */ that narrows a return value (the form pint.json's phpdoc_var_without_name keeps)
        RemoveNonExistingVarAnnotationRector::class,
        // Can't read @phpstan-ignore, so it deletes POINT_INDEX_TYPE, which documents the point tuple layout
        RemoveUnusedPrivateClassConstantRector::class => [__DIR__ . '/src/MapPoints/MapCacheFileManager.php'],
        // ValidatorTest's arrow-function cases test that form of callback, which this rule would make first-class callables
        ArrowFunctionDelegatingCallToFirstClassCallableRector::class => [__DIR__ . '/tests/Unit/Framework/Validation/ValidatorTest.php'],
        // renderComponent()'s $p looks unused, but the template it includes reads it
        RemoveUnusedPrivateMethodParameterRector::class => [__DIR__ . '/src/Framework/View/ViewRenderer.php'],
    ]);
