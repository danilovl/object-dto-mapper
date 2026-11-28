<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};

/**
 * @implements Rule<FuncCall>
 */
final class NoNestedArrayFunctionRule implements Rule
{
    public function getNodeType(): string
    {
        return FuncCall::class;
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

            if (!str_starts_with($value->name->toLowerString(), 'array_')) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message('Assign the result of an array_*() function to a variable before passing it to another function.')
                ->identifier('app.nestedArrayFunction')
                ->line($value->getStartLine())
                ->build();
        }

        return $errors;
    }
}
