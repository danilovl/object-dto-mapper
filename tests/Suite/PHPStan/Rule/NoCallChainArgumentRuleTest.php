<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\PHPStan\Rule;

use Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule\NoCallChainArgumentRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoCallChainArgumentRule>
 */
final class NoCallChainArgumentRuleTest extends RuleTestCase
{
    private const string MESSAGE = 'Assign the result of a call chain to a variable before passing it as an argument.';

    public function testReportsViolations(): void
    {
        $files = [__DIR__ . '/../../../Support/PHPStan/Fixture/CallChainArgumentFixture.php'];
        $expectedErrors = [
            [self::MESSAGE, 16],
            [self::MESSAGE, 17],
            [self::MESSAGE, 18],
        ];

        $this->analyse($files, $expectedErrors);
    }

    protected function getRule(): Rule
    {
        return new NoCallChainArgumentRule;
    }
}
