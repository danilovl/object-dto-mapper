<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

final class SingleParameterOnSeveralLines
{
    public function __construct(// error
        public string $name
    ) {}
}
