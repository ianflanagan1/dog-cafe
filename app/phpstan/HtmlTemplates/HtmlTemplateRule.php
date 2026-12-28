<?php

declare(strict_types=1);

namespace PhpStanRules\HtmlTemplates;

use App\Framework\Support\Url;
use App\Framework\View\Html;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantArrayType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Reports a call of Html::fill() whose values don't match its template's placeholders, or that puts a value where escaping
 * doesn't make it safe.
 *
 * @implements Rule<StaticCall>
 */
final readonly class HtmlTemplateRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || $node->name->toLowerString() !== 'fill' || !$this->isHtml($node, $scope)) {
            return [];
        }

        $arguments = $this->arguments($node->getArgs());
        $templates = isset($arguments['template']) ? $scope->getType($arguments['template']->value)->getConstantStrings() : [];
        $values = isset($arguments['values']) ? $scope->getType($arguments['values']->value) : null;
        $arrays = $values?->getConstantArrays() ?? [];

        if ($templates === [] || $arrays === []) {
            return [$this->error("PHPStan can't read this template and the names of its values, so it can't check them.", 'unreadable', $node->getStartLine(), 'Call Html::fill() with the template and an array of the values written out in the call.')];
        }

        $errors = [];

        foreach ($templates as $constantString) {
            $template = Template::parse($constantString->getValue());

            if (!$template->isWhole) {
                $errors[] = $this->error('This template stops inside a tag, a comment, a script or a style, so what follows it is read as part of that.', 'unfinished', $node->getStartLine(), 'End the template where it began: close what it opens.');
            }

            foreach ($arrays as $array) {
                $errors = [...$errors, ...$this->check($template, $array, $node->getStartLine())];
            }
        }

        // Two templates in one call can have the same mistake
        return array_values(array_combine(
            array_map(static fn (IdentifierRuleError $identifierRuleError): string => $identifierRuleError->getMessage(), $errors),
            $errors,
        ));
    }

    private function isHtml(StaticCall $staticCall, Scope $scope): bool
    {
        $type = $staticCall->class instanceof Name
            ? $scope->resolveTypeByName($staticCall->class)
            : $scope->getType($staticCall->class)->getObjectTypeOrClassStringObjectType();

        return new ObjectType(Html::class)->isSuperTypeOf($type)->yes();
    }

    /**
     * @param array<Arg> $args
     * @return array<string, Arg> Keyed by parameter name
     */
    private function arguments(array $args): array
    {
        $named = [];

        foreach (array_values($args) as $position => $arg) {
            if ($arg->unpack) {
                return [];
            }

            $named[$arg->name?->toString() ?? ['template', 'values'][$position] ?? ''] = $arg;
        }

        return $named;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function check(Template $template, ConstantArrayType $constantArrayType, int $line): array
    {
        $types = [];
        $errors = [];
        $optional = $constantArrayType->getOptionalKeys();

        foreach ($constantArrayType->getKeyTypes() as $index => $keyType) {
            if (!in_array($index, $optional, strict: true)) {
                $types[(string) $keyType->getValue()] = $constantArrayType->getValueTypes()[$index];
            }
        }

        $names = array_map(static fn (Placeholder $placeholder): string => $placeholder->name, $template->placeholders);

        foreach (array_diff(array_unique($names), array_keys($types)) as $name) {
            $errors[] = $this->error("The placeholder {{$name}} has no value, or may have none.", 'missingValue', $line, 'Add the value under exactly that name.');
        }

        foreach ($constantArrayType->getKeyTypes() as $keyType) {
            if (!in_array((string) $keyType->getValue(), $names, strict: true)) {
                $errors[] = $this->error("The value '{$keyType->getValue()}' has no placeholder in the template.", 'missingPlaceholder', $line, 'Put {name} where the value goes, with only letters in the name, or take the value out.');
            }
        }

        foreach ($template->placeholders as $placeholder) {
            $problem = isset($types[$placeholder->name]) ? $this->problem($placeholder->position, $types[$placeholder->name]) : null;

            if ($problem !== null) {
                $errors[] = $this->error("The value of {{$placeholder->name}} {$problem[0]}", $problem[1], $line, $problem[2]);
            }
        }

        return $errors;
    }

    /**
     * What is wrong with a value of the type in that position, the error's identifier and how to fix it.
     *
     * @return ?array{string, string, string}
     */
    private function problem(Position $position, Type $type): ?array
    {
        $safeAnywhere = TypeCombinator::union(new IntegerType(), new FloatType(), new NullType());

        if ($safeAnywhere->isSuperTypeOf($type)->yes()) {
            return null;
        }

        $objectType = new ObjectType(Html::class);
        $inQuotes = [
            "may be Html, whose quotes would end the attribute's value.",
            'htmlInAttribute',
            'Pass the text or number itself, which is escaped.',
        ];

        return match ($position) {
            Position::Text => null,
            Position::QuotedAttribute => $objectType->isSuperTypeOf($type)->no() ? null : $inQuotes,
            Position::AddressStart => match (true) {
                !$objectType->isSuperTypeOf($type)->no() => $inQuotes,
                TypeCombinator::union($safeAnywhere, new ObjectType(Url::class))->isSuperTypeOf($type)->yes() => null,
                default => [
                    "is the start of an address, and escaping doesn't stop a `javascript:` one from running.",
                    'address',
                    'Pass a Url: Url::webAddress() parses one from outside, and Url::from() takes one this program built.',
                ],
            },
            Position::Tag => TypeCombinator::union($objectType, new NullType())->isSuperTypeOf($type)->yes() ? null : [
                'is inside a tag but outside quotes, where text can add attributes of its own.',
                'tag',
                "Pass Html, such as Html::fill('checked ', []), or null.",
            ],
            Position::UnquotedAttribute => [
                'is in an attribute without quotes, where a space in it starts another attribute.',
                'unquotedAttribute',
                'Put quotes around the attribute\'s value: class="{name}".',
            ],
            Position::CodeAttribute, Position::ScriptOrStyle => [
                "is in code (a script, a style, an event handler or a srcdoc), where escaping doesn't stop it from running.",
                'code',
                'Put the value in a quoted attribute, such as data-name="{name}", and read it from the script.',
            ],
        };
    }

    private function error(string $message, string $identifier, int $line, string $tip): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier('htmlTemplate.' . $identifier)
            ->line($line)
            ->tip($tip)
            ->build();
    }
}
