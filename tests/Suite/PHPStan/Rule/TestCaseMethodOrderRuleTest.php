<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\PHPStan\Rule;

use Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule\TestCaseMethodOrderRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<TestCaseMethodOrderRule>
 */
final class TestCaseMethodOrderRuleTest extends RuleTestCase
{
    private const string ORDER = 'Order: setUp/tearDown, test methods, data providers, private and protected helpers.';

    public function testValidOrderIsAccepted(): void
    {
        $files = [
            __DIR__ . '/../../../Support/PHPStan/Fixture/ValidOrderTestFixture.php',
            __DIR__ . '/../../../Support/PHPStan/Fixture/NotATestCaseOrderFixture.php'
        ];

        $this->analyse($files, []);
    }

    public function testReportsViolations(): void
    {
        $files = [__DIR__ . '/../../../Support/PHPStan/Fixture/InvalidOrderTestFixture.php'];
        $expectedErrors = [
            ['Method "testSecond" (test methods) must be placed before data providers. ' . self::ORDER, 17],
            ['Method "provideSecondCases" (data providers) must be placed before private and protected helpers. ' . self::ORDER, 21],
            ['Method "tearDown" (setUp/tearDown) must be placed before private and protected helpers. ' . self::ORDER, 26]
        ];

        $this->analyse($files, $expectedErrors);
    }

    protected function getRule(): Rule
    {
        return new TestCaseMethodOrderRule;
    }
}
