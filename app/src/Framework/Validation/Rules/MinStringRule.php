<?php

declare(strict_types=1);

namespace App\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use InvalidArgumentException;
use Override;

final readonly class MinStringRule implements RuleInterface
{
    private function __construct(private int $min)
    {
    }

    /**
     * Throws InvalidArgumentException when the limit is less than 1.
     */
    public static function of(int $min): self
    {
        if ($min < 1) {
            throw new InvalidArgumentException();
        }

        return new self($min);
    }

    #[Override]
    public function validate(string $field, mixed $value): ?Error
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException();
        }

        if (strlen($value) < $this->min) {
            $min = $this->min;

            $min .= $min > 1
                ? ' characters'
                : ' character';

            return Error::of(
                code: ErrorCode::ParameterTooShort,
                placeholders: ['field' => $field, 'parameter' => $min],
            );
        }

        return null;
    }
}
