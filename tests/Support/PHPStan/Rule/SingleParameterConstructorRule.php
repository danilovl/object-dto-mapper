<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};

/**
 * @implements Rule<ClassMethod>
 */
final class SingleParameterConstructorRule implements Rule
{
    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->name->toLowerString() !== '__construct' || count($node->params) !== 1) {
            return [];
        }

        $line = $node->name->getStartLine();
        $parameter = $node->params[0];

        if ($parameter->getStartLine() === $line && $parameter->getEndLine() === $line) {
            return [];
        }

        $error = RuleErrorBuilder::message('Declare a constructor with a single parameter on one line.')
            ->identifier('app.singleParameterConstructor')
            ->line($line)
            ->build();

        return [$error];
    }
}
