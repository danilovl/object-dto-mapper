<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class MapTargetWinsDto
{
    /**
     * @param list<OtherItemDto> $value
     */
    public function __construct(
        #[Map(target: ItemDto::class)]
        public array $value
    ) {}
}
