<?php

declare(strict_types=1);

namespace PhpStanRules\HtmlTemplates;

use App\Framework\View\Html;
use Override;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Node\StaticMethodCallableNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * Reports `Html::fill(...)`, a closure over the method, since HtmlTemplateRule can't check what it is called with.
 *
 * @implements Rule<StaticMethodCallableNode>
 */
final readonly class HtmlTemplateCallableRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return StaticMethodCallableNode::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $name = $node->getName();
        $class = $node->getClass();

        if (
            !$name instanceof Identifier
            || $name->toLowerString() !== 'fill'
            || !$class instanceof Name
            || !new ObjectType(Html::class)->isSuperTypeOf($scope->resolveTypeByName($class))->yes()
        ) {
            return [];
        }

        return [RuleErrorBuilder::message("PHPStan can't check the templates and values that Html::fill(...) is called with.")
            ->identifier('htmlTemplate.callable')
            ->tip('Pass a closure that calls Html::fill() with its template written out.')
            ->build()];
    }
}
