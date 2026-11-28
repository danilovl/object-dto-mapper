<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Context;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemEntity;

final class RecordedParentEntity
{
    /**
     * @param list<ItemEntity> $items
     */
    public function __construct(
        public string $title,
        public ItemEntity $child,
        public array $items
    ) {}
}
