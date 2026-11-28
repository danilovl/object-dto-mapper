<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Danilovl\ObjectDtoMapper\Tests\Support\Mock\Collection\ItemDto;

final class VarDocDto
{
    public function __construct(
        /**
         * @var list<ItemDto>
         */
        public array $value,
        public string $label = ''
    ) {}
}
