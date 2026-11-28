<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\{
    Param,
    Stmt
};
use PHPStan\Analyser\Scope;
use PHPStan\Node\VirtualNode;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};

/**
 * Tests may describe data provider rows with array shapes, src passes structured data as objects.
 *
 * @implements Rule<Node>
 */
final class NoArrayShapeRule implements Rule
{
    private const string SOURCE_DIRECTORY = '/src/';

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        // PHPStan virtual nodes extend Stmt and repeat the doc comment of the real node
        if ($node instanceof VirtualNode || (!$node instanceof Stmt && !$node instanceof Param)) {
            return [];
        }

        $docComment = $node->getDocComment();
        if ($docComment === null || !str_contains($scope->getFile(), self::SOURCE_DIRECTORY)) {
            return [];
        }

        if (!str_contains($docComment->getText(), 'array{')) {
            return [];
        }

        $error = RuleErrorBuilder::message('Do not describe structured data with array{...} in src: use an object.')
            ->identifier('app.noArrayShape')
            ->line($node->getStartLine())
            ->build();

        return [$error];
    }
}
