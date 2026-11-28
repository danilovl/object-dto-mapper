<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};
use PHPUnit\Framework\TestCase;

/**
 * @implements Rule<InClassNode>
 */
final class TestCaseMethodOrderRule implements Rule
{
    private const array LIFECYCLE_METHODS = ['setupbeforeclass', 'teardownafterclass', 'setup', 'teardown'];

    private const array GROUP_NAMES = ['setUp/tearDown', 'test methods', 'data providers', 'private and protected helpers'];

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $ancestor = $node->getClassReflection()->getAncestorWithClassName(TestCase::class);
        if ($ancestor === null) {
            return [];
        }

        $errors = [];
        $previousGroup = 0;

        foreach ($node->getOriginalNode()->getMethods() as $method) {
            $group = $this->group($method);

            if ($group < $previousGroup) {
                $message = sprintf(
                    'Method "%s" (%s) must be placed before %s. Order: setUp/tearDown, test methods, data providers, private and protected helpers.',
                    $method->name->toString(),
                    self::GROUP_NAMES[$group],
                    self::GROUP_NAMES[$previousGroup]
                );

                $errors[] = RuleErrorBuilder::message($message)
                    ->identifier('app.testMethodOrder')
                    ->line($method->name->getStartLine())
                    ->build();

                continue;
            }

            $previousGroup = $group;
        }

        return $errors;
    }

    private function group(ClassMethod $method): int
    {
        $name = $method->name->toLowerString();

        return match (true) {
            in_array($name, self::LIFECYCLE_METHODS, true) => 0,
            !$method->isPublic() => 3,
            $method->isStatic() => 2,
            default => 1
        };
    }
}
