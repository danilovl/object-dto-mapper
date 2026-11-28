<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\PHPStan\Rule;

use Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule\SingleParameterConstructorRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<SingleParameterConstructorRule>
 */
final class SingleParameterConstructorRuleTest extends RuleTestCase
{
    private const string MESSAGE = 'Declare a constructor with a single parameter on one line.';

    public function testValidConstructorsAreAccepted(): void
    {
        $files = [
            __DIR__ . '/../../../Support/PHPStan/Fixture/SingleParameterOnOneLine.php',
            __DIR__ . '/../../../Support/PHPStan/Fixture/SeveralParameters.php'
        ];

        $this->analyse($files, []);
    }

    public function testReportsViolations(): void
    {
        $files = [
            __DIR__ . '/../../../Support/PHPStan/Fixture/SingleParameterOnSeveralLines.php',
            __DIR__ . '/../../../Support/PHPStan/Fixture/SingleParameterWithAttribute.php'
        ];
        $expectedErrors = [
            [self::MESSAGE, 7],
            [self::MESSAGE, 9]
        ];

        $this->analyse($files, $expectedErrors);
    }

    protected function getRule(): Rule
    {
        return new SingleParameterConstructorRule;
    }
}
