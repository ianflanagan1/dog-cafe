<?php

declare(strict_types=1);

namespace App\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use InvalidArgumentException;
use Override;

final readonly class MaxIntRule implements RuleInterface
{
    public function __construct(private int $max)
    {
    }

    #[Override]
    public function validate(string $field, mixed $value): ?Error
    {
        if (!is_int($value)) {
            throw new InvalidArgumentException();
        }

        if ($value > $this->max) {
            return Error::of(
                code: ErrorCode::ParameterTooLarge,
                placeholders: ['field' => $field, 'parameter' => $this->max],
            );
        }

        return null;
    }
}
