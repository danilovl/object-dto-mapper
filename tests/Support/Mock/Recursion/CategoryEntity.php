<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Recursion;

final class CategoryEntity
{
    public function __construct(
        public string $name,
        public ?self $parent = null
    ) {}
}
