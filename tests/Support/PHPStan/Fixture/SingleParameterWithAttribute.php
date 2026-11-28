<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\PHPStan\Fixture;

use SensitiveParameter;

final class SingleParameterWithAttribute
{
    public function __construct(// error
        #[SensitiveParameter]
        public string $password
    ) {}
}
