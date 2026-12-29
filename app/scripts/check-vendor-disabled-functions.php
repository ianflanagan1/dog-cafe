<?php

declare(strict_types=1);

/**
 * Fails when a production Composer package calls a function that production disables (`disable_functions` in the
 * production php.ini), unless the call is listed in vendor-disabled-function-calls.php.
 *
 * Such a call works in dev and tests, then throws "Call to undefined function" in production, so a new one must be
 * reviewed before it ships. Dev-only packages are skipped: they never run in production.
 *
 * Static only: dynamic calls such as call_user_func('exec') are not detected.
 *
 * Usage: php scripts/check-vendor-disabled-functions.php path/to/production/php.ini
 * Runs from Composer's post-install-cmd and post-update-cmd on the host, which pass deploy/php/php.ini, and in the
 * production image build.
 */

use IanFlanagan\PhpConsole\Console;
use IanFlanagan\PhpFiles\DirectoryEntryKind;
use IanFlanagan\PhpFiles\DirectoryLister;
use IanFlanagan\PhpFiles\LocalFiles;
use IanFlanagan\PhpResultType\Failure;

require __DIR__ . '/../vendor/autoload.php';

const VENDOR_DIR = __DIR__ . '/../vendor';

$iniPath = $argv[1] ?? null;

if (!is_string($iniPath)) {
    new Console()->writeError("Usage: php scripts/check-vendor-disabled-functions.php path/to/production/php.ini\n");
    exit(2);
}

$disabled = disabledFunctions($iniPath);

/** @var array<string, array<string, non-empty-string>> */
$allowed = require __DIR__ . '/vendor-disabled-function-calls.php';

$found = [];

foreach (productionPackages() as $package => $unshipped) {
    foreach (calledFunctions(
        package: $package,
        unshipped: $unshipped,
        functions: $disabled,
    ) as $function => $locations) {
        $found[$package][$function] = $locations;
    }
}

$failures = [];

foreach ($found as $package => $locationsByFunction) {
    foreach ($locationsByFunction as $function => $locations) {
        if (!isset($allowed[$package][$function])) {
            $failures[] = "{$package} calls {$function}(), which production disables:\n    " . implode(
                separator: "\n    ",
                array: $locations,
            );
        }
    }
}

foreach ($allowed as $package => $functions) {
    foreach (array_keys($functions) as $function) {
        if (!isset($found[$package][$function])) {
            $failures[] = "{$package} no longer calls {$function}() (or isn't installed): remove it from vendor-disabled-function-calls.php";
        }
    }
}

if ($failures !== []) {
    new Console()->writeError(
        implode("\n", $failures) . "\n\n"
            . "Each call either needs an entry in scripts/vendor-disabled-function-calls.php saying why it can't run here,\n"
            . "or the function must be re-enabled in deploy/php/php.ini.\n",
    );
    exit(1);
}

new Console()->writeOutput(
    'Production vendor code calls no disabled functions beyond the ' . array_sum(array_map(count(...), $allowed)) . " reviewed in vendor-disabled-function-calls.php\n",
);

function contentsOf(string $path): string
{
    $result = new LocalFiles()->read($path);

    if ($result instanceof Failure) {
        new Console()->writeError("Can't read {$path}: {$result->error->name}\n");
        exit(2);
    }

    return $result->value;
}

/**
 * @return array<string, true>
 */
function disabledFunctions(string $iniPath): array
{
    $ini = parse_ini_string(
        ini_string: contentsOf($iniPath),
        process_sections: false,
        scanner_mode: INI_SCANNER_RAW,
    );
    $list = is_array($ini) ? ($ini['disable_functions'] ?? '') : '';

    if (!is_string($list) || trim($list) === '') {
        new Console()->writeError("{$iniPath} has no disable_functions\n");
        exit(2);
    }

    $names = preg_split(
        pattern: '/[\s,]+/',
        subject: strtolower(trim($list)),
        limit: -1,
        flags: PREG_SPLIT_NO_EMPTY,
    );

    return array_fill_keys(
        keys: $names === false
            ? []
            : $names,
        value: true,
    );
}

/**
 * @return array<string, list<string>> Package name => the directories at its top that never ship
 */
function productionPackages(): array
{
    $installed = json_decode(
        json: contentsOf(VENDOR_DIR . '/composer/installed.json'),
        associative: true,
        flags: 0,
    );

    if (!is_array($installed) || !is_array($installed['packages'] ?? null)) {
        new Console()->writeError("vendor/composer/installed.json is missing or unreadable\n");
        exit(2);
    }

    $devPackageNames = is_array($installed['dev-package-names'] ?? null) ? $installed['dev-package-names'] : [];
    $devPackages = array_fill_keys(
        keys: array_filter($devPackageNames, is_string(...)),
        value: true,
    );
    $packages = [];

    foreach ($installed['packages'] as $package) {
        $name = is_array($package) ? $package['name'] ?? null : null;

        if (is_string($name) && $package['install-path'] !== null && !isset($devPackages[$name])) {
            $packages[$name] = unshippedDirectories($package);
        }
    }

    ksort($packages, SORT_STRING);

    return $packages;
}

/**
 * The development tools, their caches and the tests of a package that Composer links to its checkout on this machine.
 * None for others.
 *
 * @param array<mixed> $package
 * @return list<string>
 */
function unshippedDirectories(array $package): array
{
    return is_array($package['dist'] ?? null) && ($package['dist']['type'] ?? null) === 'path'
        ? ['cache', 'tests', 'vendor']
        : [];
}

/**
 * @param list<string> $unshipped
 * @param array<string, true> $functions
 * @return array<string, list<string>> Function => "file:line" of each call
 */
function calledFunctions(string $package, array $unshipped, array $functions): array
{
    $calls = [];

    foreach (phpFiles(
        packageDirectory: VENDOR_DIR . '/' . $package,
        within: '',
        unshipped: $unshipped,
    ) as $file) {
        foreach (callLines(contentsOf(VENDOR_DIR . '/' . $package . '/' . $file), $functions) as $function => $lines) {
            foreach ($lines as $line) {
                $calls[$function][] = $file . ':' . $line;
            }
        }
    }

    return $calls;
}

/**
 * @param string $within The directory to look in, from the package's own: empty, or ending in a slash
 * @param list<string> $unshipped Directories at the top of the package to leave out
 * @return list<string> Each file's path from the package's directory
 */
function phpFiles(string $packageDirectory, string $within, array $unshipped): array
{
    $result = new DirectoryLister()->entries($packageDirectory . '/' . $within);

    if ($result instanceof Failure) {
        new Console()->writeError("Can't list {$packageDirectory}/{$within}: {$result->error->name}\n");
        exit(2);
    }

    $files = [];

    foreach ($result->value->items as $item) {
        $path = $within . $item->name;

        if ($item->kind === DirectoryEntryKind::Directory && !in_array(
            needle: $path,
            haystack: $unshipped,
            strict: true,
        )) {
            array_push(
                $files,
                ...phpFiles(
                    packageDirectory: $packageDirectory,
                    within: $path . '/',
                    unshipped: $unshipped,
                ),
            );
        } elseif ($item->kind === DirectoryEntryKind::File && str_ends_with($item->name, '.php')) {
            $files[] = $path;
        }
    }

    return $files;
}

/**
 * @param array<string, true> $functions
 * @return array<string, list<int>> Function => line of each call
 */
function callLines(string $code, array $functions): array
{
    $lines = [];
    $tokens = array_values(PhpToken::tokenize($code));

    foreach ($tokens as $i => $token) {
        $name = strtolower(ltrim($token->text, '\\'));

        if ($token->is([T_STRING, T_NAME_FULLY_QUALIFIED]) && isset($functions[$name]) && isGlobalFunctionCall(
            tokens: $tokens,
            index: $i,
        )) {
            $lines[$name][] = $token->line;
        }
    }

    return $lines;
}

/**
 * True for `name(` and `\name(`, false for methods, declarations, `new name(` and constants.
 *
 * @param array<int, PhpToken> $tokens
 */
function isGlobalFunctionCall(array $tokens, int $index): bool
{
    $next = $index + 1;
    while (($tokens[$next] ?? null)?->isIgnorable() === true) {
        ++$next;
    }

    if (($tokens[$next] ?? null)?->text !== '(') {
        return false;
    }

    $previous = $index - 1;
    while (($tokens[$previous] ?? null)?->isIgnorable() === true) {
        --$previous;
    }

    $before = $tokens[$previous] ?? null;

    return $before === null
        || !$before->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST]);
}
