<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

final class GroupedItemEntity
{
    public function __construct(
        public string $title,
        public string $secret
    ) {}
}
