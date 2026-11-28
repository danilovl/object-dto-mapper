<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\{
    CallLike,
    New_
};
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};

/**
 * @implements Rule<CallLike>
 */
final class NoMultiArgumentNewArgumentRule implements Rule
{
    public function getNodeType(): string
    {
        return CallLike::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->isFirstClassCallable()) {
            return [];
        }

        $errors = [];
        foreach ($node->getArgs() as $arg) {
            $value = $arg->value;
            if (!$value instanceof New_ || count($value->args) < 2) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message('Assign an object created with several arguments to a variable before passing it as an argument.')
                ->identifier('app.newArgument')
                ->line($value->getStartLine())
                ->build();
        }

        return $errors;
    }
}
