<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\{
    ArrowFunction,
    Closure,
    Match_,
    MethodCall,
    NullsafeMethodCall,
    StaticCall,
    Ternary
};
use PhpParser\Node\Stmt\{
    Do_,
    ElseIf_,
    Foreach_,
    If_,
    Switch_,
    While_
};
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};

/**
 * Built-in functions (is_string(), count(), in_array()) stay allowed, method calls with arguments are not.
 *
 * @implements Rule<Node>
 */
final class NoCallWithArgumentsInConditionRule implements Rule
{
    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $condition = match (true) {
            $node instanceof If_, $node instanceof ElseIf_, $node instanceof While_, $node instanceof Do_, $node instanceof Ternary, $node instanceof Match_, $node instanceof Switch_ => $node->cond,
            $node instanceof Foreach_ => $node->expr,
            default => null
        };

        if ($condition === null) {
            return [];
        }

        $hasCallWithArguments = $this->containsCallWithArguments($condition);
        if (!$hasCallWithArguments) {
            return [];
        }

        $error = RuleErrorBuilder::message('Assign the result of a method call with arguments to a variable before using it in a control structure.')
            ->identifier('app.callInCondition')
            ->line($condition->getStartLine())
            ->build();

        return [$error];
    }

    private function containsCallWithArguments(Node $node): bool
    {
        if ($node instanceof Closure || $node instanceof ArrowFunction) {
            return false;
        }

        $isMethodCall = $node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall;
        if ($isMethodCall && !$node->isFirstClassCallable() && count($node->getArgs()) > 0) {
            return true;
        }

        foreach ($node->getSubNodeNames() as $name) {
            $subNode = $node->{$name};
            $children = is_array($subNode) ? $subNode : [$subNode];

            foreach ($children as $child) {
                if (!$child instanceof Node) {
                    continue;
                }

                $hasCallWithArguments = $this->containsCallWithArguments($child);
                if ($hasCallWithArguments) {
                    return true;
                }
            }
        }

        return false;
    }
}
