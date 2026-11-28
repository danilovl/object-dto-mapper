<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\{
    CallLike,
    FuncCall
};
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};

/**
 * @implements Rule<CallLike>
 */
final class NoSprintfArgumentRule implements Rule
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
            if (!$value instanceof FuncCall || !$value->name instanceof Name) {
                continue;
            }

            if ($value->name->toLowerString() !== 'sprintf') {
                continue;
            }

            $errors[] = RuleErrorBuilder::message('Assign the sprintf() result to a variable before passing it as an argument.')
                ->identifier('app.sprintfArgument')
                ->line($value->getStartLine())
                ->build();
        }

        return $errors;
    }
}
