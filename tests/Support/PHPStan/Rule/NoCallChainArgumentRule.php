<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\{
    ArrayDimFetch,
    CallLike,
    FuncCall,
    MethodCall,
    New_,
    NullsafeMethodCall,
    NullsafePropertyFetch,
    PropertyFetch,
    StaticCall
};
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};

/**
 * @implements Rule<CallLike>
 */
final class NoCallChainArgumentRule implements Rule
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
            $callCount = $this->countChainedCalls($arg->value);
            if ($callCount < 2) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message('Assign the result of a call chain to a variable before passing it as an argument.')
                ->identifier('app.callChainArgument')
                ->line($arg->getStartLine())
                ->build();
        }

        return $errors;
    }

    private function countChainedCalls(Expr $expr): int
    {
        $count = 0;

        while (true) {
            if ($expr instanceof MethodCall || $expr instanceof NullsafeMethodCall) {
                $count++;
                $expr = $expr->var;

                continue;
            }

            if ($expr instanceof PropertyFetch || $expr instanceof NullsafePropertyFetch || $expr instanceof ArrayDimFetch) {
                $expr = $expr->var;

                continue;
            }

            if ($expr instanceof FuncCall || $expr instanceof StaticCall || $expr instanceof New_) {
                $count++;
            }

            return $count;
        }
    }
}
