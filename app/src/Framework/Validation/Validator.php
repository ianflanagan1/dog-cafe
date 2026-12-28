<?php

declare(strict_types=1);

namespace App\Framework\Validation;

use App\Framework\Errors\Error;
use App\Framework\Support\StandardTypes;

/**
 * Class to handle filtering and validation of input data according to expected input definitions.
 *
 * This class separates concerns into two main steps:
 * 1. Filtering: Sanitizes and coerces raw input values using PHP's filter_var with specified filter types, options,
 *    and default values. Filtering normalizes inputs before validation, ensuring consistent types.
 *
 * 2. Validation: Applies business or domain validation rules to filtered values. Validation rules are expressed as
 *    strings (e.g. "required", "min:5") and converted to RuleInterface objects by RuleFactory. On validation failure,
 *    collects errors and throws InputValidationException.
 *
 * @phpstan-import-type Inputs from StandardTypes
 * @phpstan-import-type Validated from StandardTypes
 *
 * @phpstan-type ExpectedInputs array<
 *      int|non-empty-string,
 *      non-empty-string|array{
 *          filter?: array{
 *              type?: int,
 *              options?: mixed,
 *              default?: mixed,
 *          },
 *          rules?: list<non-empty-string>
 *      }
 * >
 */
final class Validator
{
    /**
     * Filter and validate input data against expected inputs.
     *
     * This method first applies filtering (using filter_var and defaults) on each field, then validates filtered values
     * against the provided rules.
     *
     * @param Inputs $inputs Raw inputs i.e. $_GET, $_POST
     * @param ExpectedInputs $expectedInputs Definitions of expected fields with filter settings and validation rules to apply
     * @return Validated
     */
    public static function handle(array $inputs, array $expectedInputs): array
    {
        $errors = [];
        $validated = [];

        foreach ($expectedInputs as $key => $expectedInput) {

            // If indexed/non-associative, the value is the field name and there no properties
            if (is_int($key) && is_string($expectedInput)) {
                $field = $expectedInput;
                $properties = [];

                // Otherwise, if properties is not an array, convert to empty array
            } else {
                $field = $key;
                $properties = is_array($expectedInput)
                    ? $expectedInput
                    : [];
            }

            /** @phpstan-var non-empty-string $field */

            $value = self::filter(
                $inputs,
                $field,
                $properties['filter']['type'] ?? FILTER_UNSAFE_RAW,
                $properties['filter']['options'] ?? null,
                $properties['filter']['default'] ?? null,
            );

            $type = get_debug_type($value);

            self::validate(
                $errors,
                $field,
                $value,
                $properties['rules'] ?? null,
                $type,
            );

            $validated[$field] = $value;
        }

        if ($errors !== []) {
            throw new InputValidationException($inputs, $errors);
        }

        return $validated;
    }

    /**
     * @param Inputs $inputs
     */
    private static function filter(array $inputs, string $field, int $type, mixed $options, mixed $default): mixed
    {
        if (!isset($inputs[$field])) {
            return $default;
        }

        // Every field takes one value, but filter_var would run a callback on each element of an array and return an array
        if (is_array($inputs[$field])) {
            return $default;
        }

        $value = filter_var(
            $inputs[$field],
            $type,
            ['options' => $options],
        );

        if (!$value) {
            return $default;
        }

        return $value;
    }

    /**
     * @param list<Error> $errors
     * @param non-empty-string $field
     * @param ?list<non-empty-string> $rules
     */
    private static function validate(array &$errors, string $field, mixed $value, ?array $rules, string $type): void
    {
        if ($rules === null) {
            return;
        }

        foreach ($rules as $rule) {
            $object = RuleFactory::fromString($rule, $type);
            $error = $object->validate($field, $value);

            if ($error instanceof Error) {
                $errors[] = $error;
                break; // stop on first failure per field
            }
        }
    }
}
