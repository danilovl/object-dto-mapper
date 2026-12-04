<?php declare(strict_types=1);

namespace Danilovl\ObjectDtoMapper\Tests\Support\Mock\Inference;

use Symfony\Component\Serializer\Attribute\Groups;

final class GroupedListDocDto
{
    /**
     * @param list<GroupedItemDto> $value
     */
    public function __construct(
        #[Groups(['public'])]
        public array $value
    ) {}
}
