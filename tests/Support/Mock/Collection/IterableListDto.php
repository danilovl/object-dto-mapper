<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection;

use Danilovl\ObjectDtoMapper\Attribute\Map;

final class IterableListDto
{
    /**
     * @param iterable<array-key, ItemDto|null> $value
     */
    public function __construct(
        #[Map(target: ItemDto::class)]
        public iterable $value
    ) {}
}
