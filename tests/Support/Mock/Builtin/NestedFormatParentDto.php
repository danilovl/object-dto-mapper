<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class NestedFormatParentDto
{
    public function __construct(
        #[Map(source: 'value')]
        public FormatInvalidValueDto $child
    ) {}
}
