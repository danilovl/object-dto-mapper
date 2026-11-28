<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class NestedListDocDto
{
    /**
     * @param list<list<ItemDto>> $value
     */
    public function __construct(public array $value) {}
}
