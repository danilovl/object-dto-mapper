<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class ListDocDto
{
    /**
     * @param list<ItemDto> $value
     */
    public function __construct(public array $value) {}
}
