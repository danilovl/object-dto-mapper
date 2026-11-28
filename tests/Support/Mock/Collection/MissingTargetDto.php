<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class MissingTargetDto
{
    // @phpstan-ignore argument.type
    public function __construct(#[Map(target: 'Danilovl\\ObjectDtoMapper\\Tests\\Missing\\ItemDto')] public array $value) {}
}
