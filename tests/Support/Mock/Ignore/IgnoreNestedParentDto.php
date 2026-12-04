<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Ignore;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class IgnoreNestedParentDto
{
    public function __construct(
        #[Map(source: 'value')]
        public IgnoreRequiredDto $child
    ) {}
}
