<?php

declare(strict_types=1);

namespace App\Framework\Validation;

use App\Framework\Validation\Rules\MaxFloatRule;
use App\Framework\Validation\Rules\MaxIntRule;
use App\Framework\Validation\Rules\MaxStringRule;
use App\Framework\Validation\Rules\MinFloatRule;
use App\Framework\Validation\Rules\MinIntRule;
use App\Framework\Validation\Rules\MinStringRule;
use App\Framework\Validation\Rules\RequiredRule;
use App\Framework\Validation\Rules\RuleInterface;
use App\Validation\Rules\Venue\MightBeExtIdRule;
use InvalidArgumentException;

final class RuleFactory
{
    public static function fromString(string $rule, string $type): RuleInterface
    {
        $parts = explode(
            separator: ':',
            string: $rule,
            limit: 2,
        );
        $name = $parts[0];
        $parameter = $parts[1] ?? null;

        return match (strtolower($name)) {
            'required' => new RequiredRule(),
            'min' => match($type) {
                'string'    => MinStringRule::of((int) $parameter),
                'int'       => new MinIntRule((int) $parameter),
                'float'     => new MinFloatRule((float) $parameter),
                default     => throw new InvalidArgumentException("Invalid type ({$type}) for `min`: {$name}"),
            },
            'max' => match ($type) {
                'string'    => MaxStringRule::of((int) $parameter),
                'int'       => new MaxIntRule((int) $parameter),
                'float'     => new MaxFloatRule((float) $parameter),
                default     => throw new InvalidArgumentException("Invalid type ({$type}) for `min`: {$name}"),
            },
            'extid' => new MightBeExtIdRule(),
            default => throw new InvalidArgumentException("Unknown rule: {$name}"),
        };
    }
}
