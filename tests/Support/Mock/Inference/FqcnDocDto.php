<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

final class FqcnDocDto
{
    /**
     * @param list<\Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto> $value
     */
    public function __construct(public array $value) {}
}
