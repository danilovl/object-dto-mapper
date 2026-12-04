<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Attribute\Map;
use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class TransformedDocDto
{
    /**
     * @param list<ItemDto> $value
     */
    public function __construct(
        #[Map(transform: [ItemsTransformer::class, 'reverse'])]
        public array $value
    ) {}
}
