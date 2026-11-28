<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Builtin;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Condition\NotNull;
use Danilovl\ObjectDtoMapper\Transformer\FormatDateTime;

final class FormatDateDto
{
    public function __construct(
        #[Map(source: 'createdAt', transform: new FormatDateTime('d.m.Y'))]
        public ?string $date,
        #[Map(source: 'createdAt', transform: new FormatDateTime('Y-m-d H:i', 'Europe/Prague'))]
        public ?string $prague,
        #[Map(source: 'createdAt')]
        public ?string $global,
        #[Map(source: 'createdAt', if: new NotNull, transform: new FormatDateTime('Y'))]
        public string $year = 'n/a'
    ) {}
}
