<?php

declare(strict_types=1);

namespace App\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use App\Framework\Support\FloatComparator;
use InvalidArgumentException;
use Override;

final readonly class MinFloatRule implements RuleInterface
{
    public function __construct(private float $min)
    {
    }

    #[Override]
    public function validate(string $field, mixed $value): ?Error
    {
        if (!is_float($value)) {
            throw new InvalidArgumentException();
        }

        if (FloatComparator::lessThan($value, $this->min)) {
            return Error::of(
                code: ErrorCode::ParameterTooSmall,
                placeholders: ['field' => $field, 'parameter' => $this->min],
            );
        }

        return null;
    }
}
