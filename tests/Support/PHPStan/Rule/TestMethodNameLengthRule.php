<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\{
    Rule,
    RuleErrorBuilder
};
use PHPUnit\Framework\TestCase;

/**
 * @implements Rule<ClassMethod>
 */
final class TestMethodNameLengthRule implements Rule
{
    private const int MAX_LENGTH = 40;

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $name = $node->name->toString();
        if (!str_starts_with($name, 'test') || mb_strlen($name) <= self::MAX_LENGTH) {
            return [];
        }

        $ancestor = $scope->getClassReflection()?->getAncestorWithClassName(TestCase::class);
        if ($ancestor === null) {
            return [];
        }

        $message = sprintf('Test method name "%s" is longer than %d characters: describe the behaviour in 3-5 words.', $name, self::MAX_LENGTH);
        $error = RuleErrorBuilder::message($message)
            ->identifier('app.testMethodName')
            ->line($node->name->getStartLine())
            ->build();

        return [$error];
    }
}
