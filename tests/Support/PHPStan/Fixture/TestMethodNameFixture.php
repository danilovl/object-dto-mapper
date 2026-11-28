<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

use PHPUnit\Framework\TestCase;

final class TestMethodNameFixture extends TestCase
{
    public function testShortBehaviourName(): void {}

    public function testExactlyFortyCharactersLongNameIsOkay(): void {}

    public function testThisNameIsDefinitelyLongerThanFortyCharacters(): void {} // error
}
