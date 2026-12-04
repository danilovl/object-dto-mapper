<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Transformer\FormatDateTime;

final class FormatInvalidValueDto
{
    public function __construct(
        #[Map(transform: new FormatDateTime)]
        public ?string $name
    ) {}
}
