<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

use Generator;
use PHPUnit\Framework\TestCase;

final class InvalidOrderTestFixture extends TestCase
{
    public function testFirst(): void {}

    public static function provideFirstCases(): Generator
    {
        yield [];
    }

    public function testSecond(): void {} // error

    private function helper(): void {}

    public static function provideSecondCases(): Generator // error
    {
        yield [];
    }

    protected function tearDown(): void {} // error
}
