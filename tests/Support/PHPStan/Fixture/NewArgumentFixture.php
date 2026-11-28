<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class NewArgumentFixture
{
    public function run(): void
    {
        $pair = new NewArgumentPair('a', 'b');
        $this->take($pair);
        $this->take(new NewArgumentPair('a'));
        $this->take(new NewArgumentPair('a', 'b')); // error
        $list = [new NewArgumentPair('a', 'b')];
        $this->take($list);
    }

    private function take(mixed $value): void {}
}
