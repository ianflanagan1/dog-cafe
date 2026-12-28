<?php

declare(strict_types=1);

namespace Tests\Unit\PhpStan\HtmlTemplates;

use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PhpStanRules\HtmlTemplates\HtmlTemplateRule;

/**
 * @extends RuleTestCase<HtmlTemplateRule>
 */
final class HtmlTemplateRuleTest extends RuleTestCase
{
    private const string FIXTURES = __DIR__ . '/../../../Fixtures/HtmlTemplates/';

    public function test_names_that_differ_and_calls_that_cannot_be_read_are_reported(): void
    {
        $this->assertSame([
            18 => ['missingPlaceholder', 'missingValue'],
            19 => ['missingValue'],
            20 => ['missingPlaceholder'],
            21 => ['missingPlaceholder'],
            22 => ['missingValue'],
            23 => ['missingPlaceholder', 'missingValue'],
            24 => ['missingValue'],
            25 => ['unreadable'],
            26 => ['unreadable'],
        ], $this->reported('Names.php'));
    }

    public function test_values_where_escaping_does_not_make_them_safe_are_reported(): void
    {
        $this->assertSame([
            14 => ['unquotedAttribute'],
            15 => ['unquotedAttribute'],
            16 => ['tag'],
            17 => ['tag'],
            18 => ['tag'],
            19 => ['tag'],
            20 => ['tag'],
            21 => ['code'],
            22 => ['code'],
            23 => ['code'],
            24 => ['code'],
            25 => ['code'],
            26 => ['code'],
            27 => ['htmlInAttribute'],
            28 => ['htmlInAttribute'],
            29 => ['unquotedAttribute'],
            30 => ['unquotedAttribute'],
            31 => ['htmlInAttribute'],
        ], $this->reported('Positions.php'));
    }

    public function test_addresses_that_a_text_value_can_choose_are_reported(): void
    {
        $this->assertSame([
            13 => ['address'],
            14 => ['address'],
            15 => ['address'],
            16 => ['htmlInAttribute'],
            17 => ['address'],
            18 => ['address'],
            19 => ['address'],
            20 => ['address'],
            21 => ['address'],
            22 => ['address'],
        ], $this->reported('Addresses.php'));
    }

    public function test_templates_that_stop_inside_what_they_open_are_reported(): void
    {
        $this->assertSame([
            13 => ['unfinished'],
            14 => ['unfinished'],
            15 => ['unfinished'],
            16 => ['unfinished'],
            17 => ['unfinished'],
        ], $this->reported('Unfinished.php'));
    }

    public function test_correct_templates_are_not_reported(): void
    {
        $this->assertSame([], $this->reported('Allowed.php'));
    }

    /**
     * @return array<int, list<string>> The identifiers of the errors on each line, without their prefix
     */
    private function reported(string $fixture): array
    {
        $reported = [];

        foreach ($this->gatherAnalyserErrors([self::FIXTURES . $fixture]) as $error) {
            $reported[(int) $error->getLine()][] = str_replace('htmlTemplate.', '', (string) $error->getIdentifier());
        }

        ksort($reported);

        return array_map(static function (array $identifiers): array {
            sort($identifiers);

            return $identifiers;
        }, $reported);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new HtmlTemplateRule();
    }
}
