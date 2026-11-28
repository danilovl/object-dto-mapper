<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

final class NodeDto
{
    /**
     * @param list<self> $children
     */
    public function __construct(
        public string $name,
        public array $children = []
    ) {}
}
