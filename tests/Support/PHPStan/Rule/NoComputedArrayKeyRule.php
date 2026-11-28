<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\{
    ArrayDimFetch,
    ClassConstFetch,
    ConstFetch,
    UnaryMinus,
    Variable
};
use PhpParser\Node\Scalar;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};

/**
 * @implements Rule<ArrayDimFetch>
 */
final class NoComputedArrayKeyRule implements Rule
{
    public function getNodeType(): string
    {
        return ArrayDimFetch::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $key = $node->dim;
        if ($key instanceof UnaryMinus) {
            $key = $key->expr;
        }

        $isSimple = $key === null
            || $key instanceof Variable
            || $key instanceof ConstFetch
            || $key instanceof ClassConstFetch
            || $key instanceof Scalar;

        if ($isSimple) {
            return [];
        }

        $error = RuleErrorBuilder::message('Compute the array key in a variable: only a variable, constant or literal is allowed inside [...].')
            ->identifier('app.computedArrayKey')
            ->build();

        return [$error];
    }
}
