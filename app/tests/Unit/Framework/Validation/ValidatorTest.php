<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Validation;

use App\Framework\Validation\InputValidationException;
use App\Framework\Validation\Validator;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Validation\CallbackClass;
use Tests\Fixtures\Validation\CallbackEnum;

final class ValidatorTest extends TestCase
{
    /**
     * @return Iterator<non-empty-string, array{input: mixed, output: int}>
     */
    public static function cases_to_test_filter_integer(): Iterator
    {
        yield 'Valid' => [
            'input' => '1',
            'output' => 1,
        ];
        yield 'Below min' => [
            'input' => '0',
            'output' => 6,
        ];
        yield 'Above max' => [
            'input' => '10',
            'output' => 6,
        ];
        yield 'Float' => [
            'input' => '2.1',
            'output' => 6,
        ];
        yield 'Alphabetic' => [
            'input' => 'abcd 10',
            'output' => 6,
        ];
        yield 'Empty string' => [
            'input' => '',
            'output' => 6,
        ];
        yield 'Null' => [
            'input' => null,
            'output' => 6,
        ];
        yield 'Array' => [
            'input' => ['a', 'b'],
            'output' => 6,
        ];
    }

    #[DataProvider('cases_to_test_filter_integer')]
    public function test_filter_integer(mixed $input, int $output): void
    {
        $expectedInputs = [
            'a' => [
                'filter' => [
                    'type' => FILTER_VALIDATE_INT,
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 9,
                    ],
                    'default' => 6,
                ],
            ],
        ];

        $inputs = ['a' => $input];
        $outputs = ['a' => $output];

        $validated = Validator::handle($inputs, $expectedInputs);

        $this->assertSame($outputs, $validated);
    }

    /**
     * @return Iterator<non-empty-string, array{input: mixed, output: float}>
     */
    public static function cases_to_test_filter_float(): Iterator
    {
        yield 'Valid' => [
            'input' => '1.1',
            'output' => 1.1,
        ];
        yield 'Below min' => [
            'input' => '0',
            'output' => 6.2,
        ];
        yield 'Above max' => [
            'input' => '10.2',
            'output' => 6.2,
        ];
        yield 'Alphabetic' => [
            'input' => 'abcd 10',
            'output' => 6.2,
        ];
        yield 'Empty string' => [
            'input' => '',
            'output' => 6.2,
        ];
        yield 'Null' => [
            'input' => null,
            'output' => 6.2,
        ];
        yield 'Array' => [
            'input' => ['a', 'b'],
            'output' => 6.2,
        ];
    }

    #[DataProvider('cases_to_test_filter_float')]
    public function test_filter_float(mixed $input, float $output): void
    {
        $expectedInputs = [
            'a' => [
                'filter' => [
                    'type' => FILTER_VALIDATE_FLOAT,
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 9,
                    ],
                    'default' => 6.2,
                ],
            ],
        ];

        $inputs = ['a' => $input];
        $outputs = ['a' => $output];

        $validated = Validator::handle($inputs, $expectedInputs);

        $this->assertSame($outputs, $validated);
    }

    /**
     * @return Iterator<non-empty-string, array{options: mixed, default: mixed, input: mixed, output: mixed}>
     */
    public static function cases_to_test_filter_callback(): Iterator
    {
        yield 'Enum tryFrom: match' => [
            'options' => CallbackEnum::tryFrom(...),
            'default' => CallbackEnum::CASE_CC,
            'input' => 'bb',
            'output' => CallbackEnum::CASE_BB,
        ];
        yield 'Enum tryFrom: default' => [
            'options' => CallbackEnum::tryFrom(...),
            'default' => CallbackEnum::CASE_CC,
            'input' => 'dd',
            'output' => CallbackEnum::CASE_CC,
        ];
        yield 'Enum arrow function: match' => [
            'options' => fn (string $value): ?CallbackEnum => CallbackEnum::tryFrom($value),
            'default' => CallbackEnum::CASE_CC,
            'input' => 'bb',
            'output' => CallbackEnum::CASE_BB,
        ];
        yield 'Enum arrow function: default' => [
            'options' => fn (string $value): ?CallbackEnum => CallbackEnum::tryFrom($value),
            'default' => CallbackEnum::CASE_CC,
            'input' => 'dd',
            'output' => CallbackEnum::CASE_CC,
        ];
        yield 'Class callable' => [
            'options' => [CallbackClass::class, 'fromString'],
            'default' => null,
            'input' => '11',
            'output' => new CallbackClass(11),
        ];
        yield 'Array' => [
            'options' => CallbackEnum::tryFrom(...),
            'default' => CallbackEnum::CASE_CC,
            'input' => ['bb'],
            'output' => CallbackEnum::CASE_CC,
        ];
        yield 'Nested array' => [
            'options' => CallbackEnum::tryFrom(...),
            'default' => CallbackEnum::CASE_CC,
            'input' => [['bb'], 'x' => ['y' => 'bb']],
            'output' => CallbackEnum::CASE_CC,
        ];
    }

    #[DataProvider('cases_to_test_filter_callback')]
    public function test_filter_callback(mixed $options, mixed $default, mixed $input, mixed $output): void
    {
        $expectedInputs = [
            'a' => [
                'filter' => [
                    'type' => FILTER_CALLBACK,
                    'options' => $options,
                    'default' => $default,
                ],
            ],
        ];

        $inputs = ['a' => $input];
        $outputs = ['a' => $output];

        $validated = Validator::handle($inputs, $expectedInputs);

        $this->assertEquals($outputs, $validated);
    }

    public function test_rules_run_on_the_default_used_for_an_array(): void
    {
        $expectedInputs = [
            'a' => [
                'filter' => [
                    'type' => FILTER_CALLBACK,
                    'options' => CallbackEnum::tryFrom(...),
                    'default' => null,
                ],
                'rules' => ['required'],
            ],
        ];

        $inputs = ['a' => ['bb']];

        $this->expectException(InputValidationException::class);

        Validator::handle($inputs, $expectedInputs);
    }

    public function test_with_no_properties(): void
    {
        $expectedInputs = [
            'a',
        ];

        $inputs = ['a' => 'abc'];
        $outputs = ['a' => 'abc'];

        $validated = Validator::handle($inputs, $expectedInputs);

        $this->assertSame($outputs, $validated);
    }

    public function test_throws_input_validation_exception_on_rule_failure(): void
    {
        $expectedInputs = [
            'a' => [
                'rules' => ['required'],
            ],
        ];

        $inputs = ['a' => null];

        $this->expectException(InputValidationException::class);

        Validator::handle($inputs, $expectedInputs);
    }
}
