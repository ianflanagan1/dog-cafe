<?php

declare(strict_types=1);

namespace App\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use InvalidArgumentException;
use Override;

final readonly class MinIntRule implements RuleInterface
{
    public function __construct(private int $min)
    {
    }

    #[Override]
    public function validate(string $field, mixed $value): ?Error
    {
        if (!is_int($value)) {
            throw new InvalidArgumentException();
        }

        if ($value < $this->min) {
            return Error::of(
                code: ErrorCode::ParameterTooSmall,
                placeholders: ['field' => $field, 'parameter' => $this->min],
            );
        }

        return null;
    }
}
