<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Conversion;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class InvalidIntEnumDto
{
    public function __construct(
        #[Map(source: 'invalidCode')]
        public Priority $priority
    ) {}
}
