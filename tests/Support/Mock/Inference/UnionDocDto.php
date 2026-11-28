<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class UnionDocDto
{
    /**
     * @param list<ItemDto>|ItemDto $value
     */
    public function __construct(public array|ItemDto $value) {}
}
