<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class IterableDocDto
{
    /**
     * @param iterable<int, ItemDto> $value
     */
    public function __construct(public iterable $value) {}
}
