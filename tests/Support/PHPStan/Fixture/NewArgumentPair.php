<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class NewArgumentPair
{
    public function __construct(
        public string $first,
        public string $second = ''
    ) {}
}
