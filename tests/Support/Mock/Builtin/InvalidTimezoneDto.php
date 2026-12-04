<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Transformer\FormatDateTime;

final class InvalidTimezoneDto
{
    public function __construct(
        #[Map(source: 'createdAt', transform: new FormatDateTime('Y', 'Mars/Olympus'))]
        public ?string $date
    ) {}
}
