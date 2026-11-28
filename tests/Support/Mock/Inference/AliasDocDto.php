<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto as Item;

final class AliasDocDto
{
    /**
     * @param list<Item> $value
     */
    public function __construct(public array $value) {}
}
