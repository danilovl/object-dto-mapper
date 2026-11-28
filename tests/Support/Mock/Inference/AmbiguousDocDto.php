<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class AmbiguousDocDto
{
    /**
     * @param list<ItemDto|OtherItemDto> $value
     */
    public function __construct(public array $value) {}
}
