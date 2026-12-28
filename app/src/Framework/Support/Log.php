<?php

declare(strict_types=1);

namespace App\Framework\Support;

use Throwable;

/**
 * @phpstan-import-type NonNegInt from StandardTypes
*/
final class Log
{
    private const int PRETTIFY_SIZE_LIMIT = 5000;

    public static function warning(string $message): void
    {
        self::write('WARNING', $message);
    }

    /**
     * Log a warning followed by a readable dump of a value
     */
    public static function warningWithValue(string $message, mixed $value): void
    {
        self::write('WARNING', $message . PHP_EOL . self::prettify($value));
    }

    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    /**
     * Log an error followed by a readable dump of a value
     */
    public static function errorWithValue(string $message, mixed $value): void
    {
        self::write('ERROR', $message . PHP_EOL . self::prettify($value));
    }

    public static function exception(Throwable $throwable): void
    {
        $message = $throwable::class . ': ' . $throwable->getMessage();
        $trace = $throwable->getTraceAsString();

        self::write('EXCEPTION', $message . PHP_EOL . $trace);
    }

    private static function write(string $level, string $message): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $caller = self::getCaller();

        $prefix = $caller !== null
            ? '[' . ($caller['class'] ?? '') . '::' . $caller['function'] . '(' . ($caller['line'] ?? '') . ')]'
            : '';

        $record = "[{$timestamp}] [{$level}] {$prefix} {$message}";

        $handle = fopen('php://stderr', 'a');

        // Fallback if cannot open stream
        if ($handle === false) {
            error_log($record);
            return;
        }

        fwrite($handle, $record . PHP_EOL);
        fclose($handle);
    }

    /**
     * Prepares any type of variable in a readable format and truncates the output string if the length exceeds the limit.
     *
     * @return non-empty-string
     */
    private static function prettify(mixed $dump): string
    {
        $output = self::describeValue(value: $dump, depth: 0);

        return strlen($output) > self::PRETTIFY_SIZE_LIMIT
            ? substr(string: $output, offset: 0, length: self::PRETTIFY_SIZE_LIMIT) . '... [truncated]'
            : $output;
    }

    /**
     * Returns a human-readable recursive representation of any value, including nested arrays and exceptions.
     *
     * @param NonNegInt $depth
     * @return non-empty-string
     */
    private static function describeValue(mixed $value, int $depth): string
    {
        $indent = str_repeat('  ', $depth);

        if (is_array($value)) {
            return self::describeArray($value, $depth);
        }

        if ($value === null) {
            return $indent . 'NULL';
        }

        if (is_scalar($value)) {
            return $indent . gettype($value) . ': ' . var_export(value: $value, return: true);
        }

        if ($value instanceof Throwable) {
            return $indent . $value::class . ': ' . $value->getMessage();
        }

        return $indent . gettype($value) . ': ' . print_r(value: $value, return: true);
    }

    /**
     * Recursively describes the structure and types of an array.
     *
     * @param array<mixed> $array
     * @param NonNegInt $depth
     * @return non-empty-string
     */
    private static function describeArray(array $array, int $depth): string
    {
        $output = 'array:' . PHP_EOL;

        $indent = str_repeat('  ', $depth + 1);

        foreach ($array as $key => $val) {
            $formattedKey = is_int($key)
                ? $key
                : "'$key'";

            $output .= "$indent [$formattedKey] => ";

            if (is_array($val)) {
                // Don't print "array" here — recursive call prints it
                $output .= self::describeArray($val, $depth + 2);
            } else {
                $output .= self::describeValue(value: $val, depth: 0) . PHP_EOL;
            }
        }

        return $output;
    }

    /**
     * @return ?array{
     *      class: ?class-string,
     *      function: string,
     *      line: ?int
     * }
     */
    private static function getCaller(): ?array
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

        foreach ($trace as $frame) {
            // Skip frames of this class
            if (isset($frame['class']) && $frame['class'] === self::class) {
                continue;
            }

            return [
                'class'    => $frame['class'] ?? null,
                'function' => $frame['function'],
                'line'     => $frame['line'] ?? null,
            ];
        }

        return null;
    }
}
