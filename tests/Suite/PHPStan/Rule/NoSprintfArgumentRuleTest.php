<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\PHPStan\Rule;

use Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule\NoSprintfArgumentRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoSprintfArgumentRule>
 */
final class NoSprintfArgumentRuleTest extends RuleTestCase
{
    private const string MESSAGE = 'Assign the sprintf() result to a variable before passing it as an argument.';

    public function testReportsViolations(): void
    {
        $files = [__DIR__ . '/../../../Support/PHPStan/Fixture/SprintfArgumentFixture.php'];
        $expectedErrors = [
            [self::MESSAGE, 13],
            [self::MESSAGE, 16],
        ];

        $this->analyse($files, $expectedErrors);
    }

    protected function getRule(): Rule
    {
        return new NoSprintfArgumentRule;
    }
}
