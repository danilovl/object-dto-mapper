<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class SeveralParameters
{
    public function __construct(
        public string $name,
        public string $title
    ) {}
}
