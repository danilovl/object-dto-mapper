<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\PHPStan\Rule;

use Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule\TestMethodNameLengthRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<TestMethodNameLengthRule>
 */
final class TestMethodNameLengthRuleTest extends RuleTestCase
{
    public function testReportsViolations(): void
    {
        $files = [
            __DIR__ . '/../../../Support/PHPStan/Fixture/TestMethodNameFixture.php',
            __DIR__ . '/../../../Support/PHPStan/Fixture/NotATestCaseFixture.php'
        ];
        $expectedErrors = [
            ['Test method name "testThisNameIsDefinitelyLongerThanFortyCharacters" is longer than 40 characters: describe the behaviour in 3-5 words.', 13],
        ];

        $this->analyse($files, $expectedErrors);
    }

    protected function getRule(): Rule
    {
        return new TestMethodNameLengthRule;
    }
}
