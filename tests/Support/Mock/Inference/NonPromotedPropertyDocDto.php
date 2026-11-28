<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class NonPromotedPropertyDocDto
{
    /**
     * @var list<ItemDto>
     */
    public array $value;

    /**
     * @param array<mixed> $value
     */
    public function __construct(array $value)
    {
        $items = array_filter($value, static fn (mixed $item): bool => $item instanceof ItemDto);
        $this->value = array_values($items);
    }
}
