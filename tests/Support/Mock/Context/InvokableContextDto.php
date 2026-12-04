<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class InvokableContextDto
{
    public function __construct(
        #[Map(transform: LocaleTransformService::class)]
        public string $name
    ) {}
}
