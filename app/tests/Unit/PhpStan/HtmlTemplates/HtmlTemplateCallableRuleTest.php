<?php

declare(strict_types=1);

namespace Tests\Unit\PhpStan\HtmlTemplates;

use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PhpStanRules\HtmlTemplates\HtmlTemplateCallableRule;

/**
 * @extends RuleTestCase<HtmlTemplateCallableRule>
 */
final class HtmlTemplateCallableRuleTest extends RuleTestCase
{
    private const string FIXTURES = __DIR__ . '/../../../Fixtures/HtmlTemplates/';

    public function test_only_a_closure_over_fill_is_reported(): void
    {
        $this->analyse([self::FIXTURES . 'Callables.php'], [[
            "PHPStan can't check the templates and values that Html::fill(...) is called with.",
            13,
            'Pass a closure that calls Html::fill() with its template written out.',
        ]]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new HtmlTemplateCallableRule();
    }
}
