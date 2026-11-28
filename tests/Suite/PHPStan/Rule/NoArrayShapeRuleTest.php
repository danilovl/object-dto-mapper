<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Suite\PHPStan\Rule;

use Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Rule\NoArrayShapeRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoArrayShapeRule>
 */
final class NoArrayShapeRuleTest extends RuleTestCase
{
    private const string MESSAGE = 'Do not describe structured data with array{...} in src: use an object.';

    public function testReportsViolations(): void
    {
        $files = [__DIR__ . '/../../../Support/PHPStan/Fixture/src/ArrayShapeFixture.php', __DIR__ . '/../../../Support/PHPStan/Fixture/ArrayShapeOutsideSourceFixture.php'];
        $expectedErrors = [
            [self::MESSAGE, 10],
            [self::MESSAGE, 20],
            [self::MESSAGE, 23],
        ];

        $this->analyse($files, $expectedErrors);
    }

    protected function getRule(): Rule
    {
        return new NoArrayShapeRule;
    }
}
