<?php

declare(strict_types=1);

namespace App\Framework\Validation\Rules;

use App\Framework\Errors\Error;
use App\Framework\Errors\ErrorCode;
use InvalidArgumentException;
use Override;

final readonly class MaxStringRule implements RuleInterface
{
    private function __construct(private int $max)
    {
    }

    /**
     * Throws InvalidArgumentException when the limit is less than 1.
     */
    public static function of(int $max): self
    {
        if ($max < 1) {
            throw new InvalidArgumentException();
        }

        return new self($max);
    }

    #[Override]
    public function validate(string $field, mixed $value): ?Error
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException();
        }

        if (strlen($value) > $this->max) {
            $max = $this->max;

            $max .= $max > 1
                ? ' characters'
                : ' character';

            return Error::of(
                code: ErrorCode::ParameterTooLong,
                placeholders: ['field' => $field, 'parameter' => $max],
            );
        }

        return null;
    }
}
