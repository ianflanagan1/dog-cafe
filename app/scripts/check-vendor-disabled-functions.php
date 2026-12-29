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
 * Usage: php scripts/check-vendor-disabled-functions.php [path/to/production/php.ini]
 * The php.ini defaults to the one PHP loaded, which in the php container is the production file.
 * Runs from Composer's post-install-cmd and post-update-cmd on the host, which pass deploy/php/php.ini, and in the
 * production image build.
 */

const VENDOR_DIR = __DIR__ . '/../vendor';

$iniPath = $argv[1] ?? php_ini_loaded_file();

if (!is_string($iniPath) || !is_file($iniPath)) {
    fwrite(STDERR, "Production php.ini not found\n");
    exit(2);
}

$disabled = disabledFunctions($iniPath);

/** @var array<string, array<string, non-empty-string>> */
$allowed = require __DIR__ . '/vendor-disabled-function-calls.php';

$found = [];

foreach (productionPackageDirectories() as $package => $directory) {
    foreach (calledFunctions($directory, $disabled) as $function => $locations) {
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
    fwrite(
        stream: STDERR,
        data: implode("\n", $failures) . "\n\n"
            . "Each call either needs an entry in scripts/vendor-disabled-function-calls.php saying why it can't run here,\n"
            . "or the function must be re-enabled in deploy/php/php.ini.\n",
    );
    exit(1);
}

echo 'Production vendor code calls no disabled functions beyond the ' . array_sum(array_map(count(...), $allowed)) . " reviewed in vendor-disabled-function-calls.php\n";

/**
 * @return array<string, true>
 */
function disabledFunctions(string $iniPath): array
{
    $ini = parse_ini_string(
        ini_string: (string) file_get_contents($iniPath),
        process_sections: false,
        scanner_mode: INI_SCANNER_RAW,
    );
    $list = is_array($ini) ? ($ini['disable_functions'] ?? '') : '';

    if (!is_string($list) || trim($list) === '') {
        fwrite(STDERR, "{$iniPath} has no disable_functions\n");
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
 * @return array<string, string> Package name => install directory
 */
function productionPackageDirectories(): array
{
    $installed = json_decode(
        json: (string) file_get_contents(VENDOR_DIR . '/composer/installed.json'),
        associative: true,
    );

    if (!is_array($installed) || !is_array($installed['packages'] ?? null)) {
        fwrite(STDERR, "vendor/composer/installed.json is missing or unreadable\n");
        exit(2);
    }

    $devPackageNames = is_array($installed['dev-package-names'] ?? null) ? $installed['dev-package-names'] : [];
    $devPackages = array_fill_keys(
        keys: array_filter($devPackageNames, is_string(...)),
        value: true,
    );
    $directories = [];

    foreach ($installed['packages'] as $package) {
        $name = is_array($package) ? $package['name'] ?? null : null;

        if (is_string($name) && !isset($devPackages[$name])) {
            $directories[$name] = installDirectory($package);
        }
    }

    ksort($directories);

    return array_filter($directories, is_string(...));
}

/**
 * Null for a package with no files of its own.
 *
 * @param array<mixed> $package
 */
function installDirectory(array $package): ?string
{
    $path = $package['install-path'] ?? null;
    $directory = is_string($path)
        ? realpath(VENDOR_DIR . '/composer/' . $path)
        : false;

    return $directory === false
        ? null
        : $directory;
}

/**
 * @param array<string, true> $functions
 * @return array<string, list<string>> Function => "file:line" of each call
 */
function calledFunctions(string $directory, array $functions): array
{
    $calls = [];
    // A package that Composer links to its local checkout has its development tools and tests there too, which never ship
    $isCheckout = !str_starts_with($directory, realpath(VENDOR_DIR) . '/');
    $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        iterator: new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        callback: static fn (SplFileInfo $file): bool => !$isCheckout || !in_array(
            needle: $file->getPathname(),
            haystack: [$directory . '/vendor', $directory . '/tests'],
            strict: true,
        ),
    ));

    foreach ($files as $file) {
        if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php') {
            continue;
        }

        foreach (callLines((string) file_get_contents($file->getPathname()), $functions) as $function => $lines) {
            foreach ($lines as $line) {
                $calls[$function][] = substr($file->getPathname(), strlen($directory) + 1) . ':' . $line;
            }
        }
    }

    return $calls;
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
